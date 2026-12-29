<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\StorePartPhotoRequest;
use App\Models\Part;
use App\Models\PartPhoto;
use App\Models\PartPhotoPayload;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartPhotoController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Part $part): View
    {
        return view('admin.parts.photos.index', [
            'part' => $part,
            'photos' => $part->photos()->with('payload')->orderByDesc('created_at')->orderByDesc('photo_id')->paginate(20),
        ]);
    }

    public function create(Part $part): View
    {
        return view('admin.parts.photos.form', [
            'part' => $part,
        ]);
    }

    public function store(StorePartPhotoRequest $request, Part $part): RedirectResponse
    {
        $data = $request->validated();
        $actor = $this->actorResolver->requireEmail($request);
        $payload = $request->photoPayload();
        $mimeType = $request->resolvedMimeType();

        $photo = DB::transaction(function () use ($part, $data, $actor, $payload, $mimeType): PartPhoto {
            $photo = PartPhoto::query()->create([
                'part_number' => $part->part_number,
                'photo_code' => $data['photo_code'],
                'source' => $data['source'] ?? null,
                'is_approved' => array_key_exists('is_approved', $data) ? $data['is_approved'] : null,
                'reviewed_by' => array_key_exists('is_approved', $data) && $data['is_approved'] !== null ? $actor : null,
                'reviewed_at' => array_key_exists('is_approved', $data) && $data['is_approved'] !== null ? now() : null,
                'created_by' => $actor,
                'created_at' => now(),
            ]);

            PartPhotoPayload::query()->create([
                'photo_id' => $photo->photo_id,
                'photo_data' => $payload,
                'mime_type' => $mimeType,
                'checksum' => hash('sha256', $payload),
                'created_at' => now(),
            ]);

            return $photo;
        });
        $this->logger->log($part->part_number, 'photo.created', 'Photo added', ['photo_id' => $photo->photo_id, 'photo_code' => $photo->photo_code], $actor);

        $this->audit('part_photo.create', 'part_photo', $part->part_number, ['part_number' => $part->part_number, 'photo_code' => $data['photo_code']]);

        return redirect()->route('panel.parts.photos.index', $part)->with('status', 'Photo uploaded.');
    }

    public function approve(Request $request, Part $part, PartPhoto $photo): RedirectResponse
    {
        abort_unless($photo->part_number === $part->part_number, 404);
        $data = $request->validate(['is_approved' => ['required', 'boolean']]);

        $actor = $this->actorResolver->requireEmail($request);
        $photo->update([
            'is_approved' => $data['is_approved'],
            'reviewed_by' => $actor,
            'reviewed_at' => now(),
        ]);
        $this->logger->log($part->part_number, 'photo.reviewed', 'Photo reviewed', ['photo_id' => $photo->photo_id, 'is_approved' => (bool) $data['is_approved']], $actor);

        $this->audit('part_photo.approve', 'part_photo', (string) $photo->photo_id, ['is_approved' => $data['is_approved']]);

        return redirect()->route('panel.parts.photos.index', $part)->with('status', 'Photo review updated.');
    }

    public function destroy(Request $request, Part $part, PartPhoto $photo): RedirectResponse
    {
        abort_unless($photo->part_number === $part->part_number, 404);
        $meta = ['photo_id' => $photo->photo_id, 'photo_code' => $photo->photo_code];
        $photo->delete();
        $this->logger->log($part->part_number, 'photo.deleted', 'Photo deleted', $meta, $this->actorResolver->requireEmail($request));
        $this->audit('part_photo.delete', 'part_photo', (string) $photo->photo_id, ['part_number' => $part->part_number]);

        return redirect()->route('panel.parts.photos.index', $part)->with('status', 'Photo deleted.');
    }
}
