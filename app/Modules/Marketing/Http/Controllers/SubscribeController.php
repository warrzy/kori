<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Actions\AdvanceSubscriptionIntent;
use App\Modules\Marketing\Http\Requests\SubscriptionStepRequest;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Marketing\Services\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parcours de souscription en 9 étapes — aucun paiement réel.
 */
final class SubscribeController extends Controller
{
    public function __construct(
        private readonly SiteContent $content,
        private readonly AdvanceSubscriptionIntent $action,
    ) {}

    public function show(Request $request, ?SubscriptionIntent $intent = null): Response|RedirectResponse
    {
        if ($intent === null) {
            $intent = $this->action->start($request->ip());

            return redirect()->route('marketing.subscribe.show', $intent);
        }

        $seo = $this->content->seoFor('/souscription');
        $canonical = rtrim((string) config('app.url'), '/').'/souscription';

        return Inertia::render('Marketing/Subscribe/Wizard', [
            'nav' => $this->content->navigation(),
            'seo' => $seo,
            'canonicalPath' => '/souscription',
            'intent' => $intent->toPresentation(),
            'plans' => $this->content->publicPlans(),
            'steps' => self::stepMeta(),
            'paymentNotice' => 'Aucun paiement en ligne pour le moment. Votre demande sera traitée par notre équipe.',
        ])->withViewData([
            'documentSeo' => [
                'title' => $seo['title'],
                'description' => $seo['description'],
                'noindex' => true,
                'canonical' => $canonical,
                'og_image' => rtrim((string) config('app.url'), '/').'/favicon.svg',
                'json_ld' => null,
            ],
        ]);
    }

    public function store(SubscriptionStepRequest $request, SubscriptionIntent $intent): RedirectResponse
    {
        $step = (int) $request->validated('step');
        $updated = $this->action->saveStep($intent, $step, $request->stepPayload());

        if ($updated->status === 'submitted') {
            return redirect()
                ->route('marketing.subscribe.show', $updated)
                ->with('success', 'Votre demande de souscription a été enregistrée. Aucun paiement n\'a été effectué.');
        }

        return redirect()->route('marketing.subscribe.show', $updated);
    }

    /**
     * @return list<array{step: int, title: string, description: string}>
     */
    public static function stepMeta(): array
    {
        return [
            ['step' => 1, 'title' => 'Bienvenue', 'description' => 'Présentation du parcours'],
            ['step' => 2, 'title' => 'Offre', 'description' => 'Choix de l\'offre'],
            ['step' => 3, 'title' => 'Période', 'description' => 'Mensuel ou annuel'],
            ['step' => 4, 'title' => 'Entreprise', 'description' => 'Informations légales'],
            ['step' => 5, 'title' => 'Contact', 'description' => 'Coordonnées'],
            ['step' => 6, 'title' => 'Compte', 'description' => 'Administrateur prévu'],
            ['step' => 7, 'title' => 'Besoins', 'description' => 'Caisses et utilisateurs'],
            ['step' => 8, 'title' => 'Récapitulatif', 'description' => 'Vérification'],
            ['step' => 9, 'title' => 'Confirmation', 'description' => 'Demande enregistrée'],
        ];
    }
}
