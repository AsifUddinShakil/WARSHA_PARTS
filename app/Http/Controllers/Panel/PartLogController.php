<?php

namespace App\Http\Controllers\Panel;

use App\Models\Part;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartLogController extends PanelController
{
    public function index(Request $request, Part $part): View
    {
        $logs = $part->logs()
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.parts.logs.index', [
            'part' => $part,
            'logs' => $logs,
            'filters' => $request->only(['action']),
        ]);
    }
}
