<?php

declare(strict_types=1);

namespace App\Modules\Core\Audit;

use App\Models\User;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Journalisation des actions sensibles (R-AUD-01, R-AUD-02).
 */
final readonly class AuditLogger
{
    public function __construct(
        private CurrentCompany $currentCompany,
        private AuthFactory $auth,
        private Request $request,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?Company $company = null,
        ?User $user = null,
    ): AuditLog {
        $company ??= $this->currentCompany->getOrFail();
        $actor = $user ?? $this->auth->guard()->user();

        $log = new AuditLog;
        $log->forceFill([
            'company_id' => $company->id,
            'user_id' => $actor instanceof User ? $actor->id : null,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject !== null ? $this->labelFor($subject) : null,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 255),
        ]);
        $log->save();

        return $log;
    }

    private function labelFor(Model $subject): ?string
    {
        // Lecture directe des attributs chargés : getAttribute() lève une exception
        // en mode strict pour un attribut inexistant (Model::shouldBeStrict).
        $attributes = $subject->getAttributes();
        foreach (['label', 'name', 'code', 'email'] as $attribute) {
            $value = $attributes[$attribute] ?? null;
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 255);
            }
        }

        return null;
    }
}
