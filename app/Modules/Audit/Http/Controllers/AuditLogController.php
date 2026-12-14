<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Audit\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SC-01-16 : consultation du journal d'audit de l'entreprise active.
 */
final class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:80', 'regex:/^[a-z_.]+$/'],
        ]);

        $query = AuditLog::query()->with('user')->orderByDesc('created_at')->orderByDesc('id');
        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        return Inertia::render('Audit/Index', [
            'logs' => $query->paginate(30)->withQueryString()->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'subject_label' => $log->subject_label,
                'properties' => $log->properties,
                'user' => $log->user?->name,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at->toIso8601String(),
            ]),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action')->all(),
            'filters' => ['action' => $filters['action'] ?? null],
        ]);
    }
}
