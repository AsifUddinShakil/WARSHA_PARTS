<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Resources\PartLogResource;
use App\Models\Part;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartLogController extends ResponseController
{
    public function index(Request $request, Part $part): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $logs = $part->logs()
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return $this->paginated($logs->through(fn ($log) => (new PartLogResource($log))->resolve()));
    }
}
