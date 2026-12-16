<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Actions\CloseCashSession;
use App\Modules\Cash\Actions\OpenCashSession;
use App\Modules\Cash\Actions\ValidateCashSession;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Http\Requests\CashCountRequest;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Cash\Services\CashSessionExport;
use App\Modules\Cash\Services\ClosureSummary;
use App\Modules\Cash\Services\SessionReportExcel;
use App\Modules\Cash\Services\SessionReportPdf;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Enums\PaperWidth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CashSessionController extends Controller
{
    public function __construct(
        private readonly CurrentCompany $current,
        private readonly CashQueries $queries,
    ) {}

    /**
     * Journal des sessions en CSV (R-EXP-01) : « ; », UTF-8 avec BOM (Excel), entreprise active uniquement.
     */
    public function export(Request $request): StreamedResponse
    {
        abort_unless($this->current->can(Permission::ReportsExport), 403);
        /** @var array{status?: string|null, register?: string|null, from?: string|null, to?: string|null} $filters */
        $filters = $request->validate(CashQueries::sessionFilterRules());
        $query = $this->queries->sessions($this->user($request), $filters)->with(['register', 'opener', 'closer', 'validator']);
        $company = $this->current->getOrFail();

        return response()->streamDownload(function () use ($query, $company): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, CashSessionExport::HEADERS, ';');
            $query->chunk(500, function ($sessions) use ($out, $company): void {
                foreach ($sessions as $session) {
                    fputcsv($out, CashSessionExport::row($session, $company->timezone), ';');
                }
            });
            fclose($out);
        }, 'kori-sessions-'.now($company->timezone)->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CashSession::class);

        /** @var array{status?: string|null, register?: string|null, from?: string|null, to?: string|null} $filters */
        $filters = $request->validate(CashQueries::sessionFilterRules());
        $user = $this->user($request);
        $query = $this->queries->sessions($user, $filters)->with(['register', 'opener', 'closer', 'validator']);
        $registers = $this->queries->registers($user)->get(['uuid', 'code', 'name']);

        return Inertia::render('Cash/Sessions/Index', [
            'sessions' => $query->paginate(20)->withQueryString()->through(fn (CashSession $s) => CashPresenter::session($s)),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'register' => $filters['register'] ?? null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ],
            'can' => ['export' => $this->current->can(Permission::ReportsExport)],
            'statuses' => CashSessionStatus::options(),
            'registers' => $registers->map(fn (CashRegister $r) => ['uuid' => $r->uuid, 'code' => $r->code, 'name' => $r->name])->all(),
        ]);
    }

    public function create(CashRegister $register): Response|RedirectResponse
    {
        Gate::authorize('openSession', $register);
        $register->load('openSession');

        if ($register->openSession !== null) {
            return to_route('cash.sessions.show', $register->openSession)->with('warning', 'Une session est déjà ouverte sur cette caisse.');
        }

        /** @var CashSession|null $previous */
        $previous = $register->sessions()->orderByDesc('sequence')->first();

        return Inertia::render('Cash/Sessions/Open', [
            'register' => CashPresenter::register($register),
            'denominations' => $register->currency->denominations(),
            'referenceAmount' => $previous?->money($previous->closing_counted_amount),
        ]);
    }

    public function store(CashCountRequest $request, CashRegister $register, OpenCashSession $action): RedirectResponse
    {
        Gate::authorize('openSession', $register);

        $session = $action->handle($register, $this->user($request), $request->countData());

        return to_route('cash.sessions.show', $session)->with('success', 'La session '.$session->reference().' est ouverte.');
    }

    public function show(Request $request, CashSession $session, ClosureSummary $summary): Response
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);

        $closure = $summary->for($session);

        return Inertia::render('Cash/Sessions/Show', [
            'session' => CashPresenter::session($session),
            'expected' => $session->isOpen() ? $closure['expected'] : null,
            'closure' => self::presentClosure($closure),
            'can' => [
                'close' => Gate::allows('close', $session),
                'validate' => Gate::allows('validate', $session),
                'export' => $this->current->can(Permission::ReportsExport),
                'report' => Gate::allows('view', $session),
            ],
        ]);
    }

    public function closeForm(CashSession $session, ClosureSummary $summary): Response|RedirectResponse
    {
        $session->load(['register', 'opener']);
        Gate::authorize('view', $session);

        if (! $session->isOpen()) {
            return to_route('cash.sessions.show', $session)->with('warning', 'Cette session est déjà clôturée.');
        }
        Gate::authorize('close', $session);

        $closure = $summary->for($session);

        return Inertia::render('Cash/Sessions/Close', [
            'session' => CashPresenter::session($session),
            'denominations' => $session->currency->denominations(),
            'expected' => $closure['expected'],
            'breakdown' => array_map(
                fn (array $line): array => ['key' => $line['key'], 'label' => $line['label'], 'amount' => $line['amount']],
                $closure['breakdown'],
            ),
            'closure' => self::presentClosure($closure),
        ]);
    }

    /** Rapport X/Z en PDF (R-CLO-03). */
    public function exportPdf(CashSession $session, SessionReportPdf $pdf): HttpResponse
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);
        abort_unless($this->current->can(Permission::ReportsExport), 403);

        $company = $this->current->getOrFail();
        $type = $session->isOpen() ? 'x' : 'z';
        $binary = $pdf->render($session, $company, PaperWidth::Mm80);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="kori-rapport-'.$type.'-'.$session->reference().'.pdf"',
        ]);
    }

    /** Rapport X/Z en Excel SpreadsheetML (R-CLO-03). */
    public function exportExcel(CashSession $session, SessionReportExcel $excel): HttpResponse
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);
        abort_unless($this->current->can(Permission::ReportsExport), 403);

        $company = $this->current->getOrFail();
        $type = $session->isOpen() ? 'x' : 'z';
        $xml = $excel->render($session, $company);

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="kori-rapport-'.$type.'-'.$session->reference().'.xls"',
        ]);
    }

    /**
     * @param  array{
     *     opening: Money,
     *     cash_inflows: Money,
     *     cash_outflows: Money,
     *     expected: Money,
     *     counted: Money|null,
     *     difference: Money|null,
     *     float_carry: Money|null,
     *     breakdown: list<array{key: string, label: string, amount: Money}>,
     *     payment_methods: list<array{method: string, label: string, inflows: Money, outflows: Money, net: Money}>
     * }  $closure
     * @return array<string, mixed>
     */
    private static function presentClosure(array $closure): array
    {
        return [
            'opening' => $closure['opening'],
            'cash_inflows' => $closure['cash_inflows'],
            'cash_outflows' => $closure['cash_outflows'],
            'expected' => $closure['expected'],
            'counted' => $closure['counted'],
            'difference' => $closure['difference'],
            'float_carry' => $closure['float_carry'],
            'payment_methods' => array_map(
                fn (array $row): array => [
                    'method' => $row['method'],
                    'label' => $row['label'],
                    'inflows' => $row['inflows'],
                    'outflows' => $row['outflows'],
                    'net' => $row['net'],
                ],
                $closure['payment_methods'],
            ),
        ];
    }

    public function close(CashCountRequest $request, CashSession $session, CloseCashSession $action): RedirectResponse
    {
        $session->load('register');
        Gate::authorize('close', $session);

        $closed = $action->handle($session, $this->user($request), $request->countData());
        $difference = Money::of((int) $closed->closing_difference, $closed->currency);

        return to_route('cash.sessions.show', $closed)->with(
            $difference->isZero() ? 'success' : 'warning',
            $difference->isZero() ? 'Session clôturée sans écart.' : 'Session clôturée avec un écart de '.$difference->format().'.',
        );
    }

    public function validateSession(Request $request, CashSession $session, ValidateCashSession $action): RedirectResponse
    {
        $session->load('register');
        Gate::authorize('validate', $session);

        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']], [], ['note' => 'commentaire'])['note'] ?? null;
        $action->handle($session, $this->user($request), is_string($note) ? $note : null);

        return to_route('cash.sessions.show', $session)->with('success', 'La session est validée et verrouillée.');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
