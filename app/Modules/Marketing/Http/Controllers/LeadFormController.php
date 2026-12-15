<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Actions\RecordSiteLead;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Http\Requests\StoreLeadRequest;
use Illuminate\Http\RedirectResponse;

final class LeadFormController extends Controller
{
    public function store(StoreLeadRequest $request, RecordSiteLead $action): RedirectResponse
    {
        $type = LeadType::from($request->validated('type'));
        $action->handle($type, $request->validated(), $request->ip());

        $messages = [
            'contact' => 'Votre message a bien été envoyé. Nous vous répondrons rapidement.',
            'demo' => 'Votre demande de démonstration a été enregistrée. Nous vous recontacterons.',
            'quote' => 'Votre demande de devis a été enregistrée.',
            'partnership' => 'Votre demande de partenariat a été enregistrée.',
        ];

        return back()->with('success', $messages[$type->value]);
    }
}
