<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Messaging\Models\MailLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Historique d'envoi de l'entreprise courante (R-MSG-06) : jamais les logs des autres.
 */
final class CompanyMailLogController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(Request $request): Response
    {
        $company = $this->current->getOrFail();
        $filters = $request->validate(['status' => ['nullable', 'in:queued,sent,failed,skipped']]);

        $logs = MailLog::query()
            ->forCompany($company->id)
            ->latest('id');

        if (! empty($filters['status'])) {
            $logs->where('status', $filters['status']);
        }

        return Inertia::render('Company/MailLogs', [
            'logs' => $logs->paginate(25)->withQueryString()->through(fn (MailLog $l) => $l->toPresentation()),
            'filters' => ['status' => $filters['status'] ?? null],
        ]);
    }
}
