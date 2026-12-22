<?php

namespace App\Http\Controllers\Panel;

use App\Models\PartPhoto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartPhotoListController extends PanelController
{
    public function index(Request $request): View
    {
        $photos = PartPhoto::query()
            ->with('part')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->string('search'));
                $query->where(function ($inner) use ($term): void {
                    $inner->where('part_number', 'like', "%{$term}%")
                        ->orWhere('photo_code', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('photo_id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.part-photos.index', [
            'photos' => $photos,
            'filters' => $request->only(['search']),
        ]);
    }
}
