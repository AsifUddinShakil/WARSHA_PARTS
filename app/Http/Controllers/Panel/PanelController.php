<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Panel\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

abstract class PanelController extends Controller
{
    protected function actor(): string
    {
        return (string) (Auth::user()?->email ?? 'system');
    }

    protected function audit(string $action, string $entity, ?string $entityId = null, array $changes = []): void
    {
        app(AuditLogger::class)->log($action, $entity, $entityId, $changes);
    }

    protected function back(string $message): RedirectResponse
    {
        return back()->with('status', $message);
    }
}
