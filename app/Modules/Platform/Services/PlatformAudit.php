<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Models\PlatformAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final readonly class PlatformAudit
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(string $action, ?Model $subject = null, array $properties = []): void
    {
        $label = null;
        if ($subject !== null) {
            $attributes = $subject->getAttributes();
            foreach (['name', 'code', 'email'] as $key) {
                if (is_string($attributes[$key] ?? null)) {
                    $label = mb_substr($attributes[$key], 0, 255);
                    break;
                }
            }
        }

        PlatformAuditLog::query()->create([
            'user_id' => $this->request->user()?->getAuthIdentifier(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $label,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $this->request->ip(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 255),
        ]);
    }
}
