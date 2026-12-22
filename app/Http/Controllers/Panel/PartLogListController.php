<?php

namespace App\Http\Controllers\Panel;

use App\Models\PartLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartLogListController extends PanelController
{
    public function index(Request $request): View
    {
        $logs = PartLog::query()
            ->with('part')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('part_number', 'like', "%{$term}%")
                        ->orWhere('action', 'like', "%{$term}%")
                        ->orWhere('message', 'like', "%{$term}%")
                        ->orWhere('actor_email', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.part-logs.index', [
            'logs' => $logs,
            'filters' => $request->only(['search', 'action']),
        ]);
    }
}
