<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\StorePartPhotoRequest;
use App\Http\Resources\PartPhotoResource;
use App\Models\Part;
use App\Models\PartPhoto;
use App\Models\PartPhotoPayload;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartPhotoController extends ResponseController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Request $request, Part $part): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $photos = $part->photos()
            ->with('payload')
            ->when($request->filled('photo_code'), fn ($query) => $query->where('photo_code', $request->string('photo_code')))
            ->orderByDesc('created_at')
            ->orderByDesc('photo_id')
            ->paginate($perPage);

        return $this->paginated($photos->through(fn (PartPhoto $photo) => (new PartPhotoResource($photo))->resolve()));
    }

    public function store(StorePartPhotoRequest $request, Part $part): JsonResponse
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

            return $photo->load('payload');
        });
        $this->logger->log($part->part_number, 'photo.created', 'Photo added', ['photo_id' => $photo->photo_id, 'photo_code' => $photo->photo_code], $actor);

        return $this->created((new PartPhotoResource($photo))->resolve(), 'Part photo created successfully');
    }

    public function show(Part $part, PartPhoto $photo): JsonResponse
    {
        $this->ensureBelongsToPart($part, $photo);

        return $this->success((new PartPhotoResource($photo->load('payload')))->resolve(), 'Part photo fetched successfully');
    }

    public function approve(Request $request, Part $part, PartPhoto $photo): JsonResponse
    {
        $this->ensureBelongsToPart($part, $photo);

        $data = $request->validate([
            'is_approved' => ['required', 'boolean'],
        ]);

        $actor = $this->actorResolver->requireEmail($request);
        $photo->update([
            'is_approved' => $data['is_approved'],
            'reviewed_by' => $actor,
            'reviewed_at' => now(),
        ]);
        $this->logger->log($part->part_number, 'photo.reviewed', 'Photo reviewed', ['photo_id' => $photo->photo_id, 'is_approved' => $data['is_approved']], $actor);

        return $this->success((new PartPhotoResource($photo->refresh()->load('payload')))->resolve(), 'Part photo updated successfully');
    }

    public function destroy(Part $part, PartPhoto $photo): JsonResponse
    {
        $this->ensureBelongsToPart($part, $photo);
        $meta = ['photo_id' => $photo->photo_id, 'photo_code' => $photo->photo_code];
        $photo->delete();
        $this->logger->log($part->part_number, 'photo.deleted', 'Photo deleted', $meta, $this->actorResolver->requireEmail($request));

        return $this->success(null, 'Part photo deleted successfully');
    }

    private function ensureBelongsToPart(Part $part, PartPhoto $photo): void
    {
        abort_unless($photo->part_number === $part->part_number, 404);
    }
}
