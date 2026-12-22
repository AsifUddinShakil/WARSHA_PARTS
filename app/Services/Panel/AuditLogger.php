<?php

namespace App\Services\Panel;

use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuditLogger
{
    public function log(string $action, string $entity, ?string $entityId = null, array $changes = []): void
    {
        if (! config('panel.audit.enabled', true)) {
            return;
        }

        try {
            AdminAuditLog::query()->create([
                'user_email' => (string) (Auth::user()?->email ?? 'system'),
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId,
                'changes' => $changes ?: null,
                'ip' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 255),
                'created_at' => now()->toDateTimeString(),
            ]);
        } catch (Throwable $e) {
            // Audit must never break the request.
            report($e);
        }
    }
}
