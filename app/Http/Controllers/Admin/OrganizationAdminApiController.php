<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\Org;
use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgService;
use App\Services\Org\OrgSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationAdminApiController extends ResponseController
{
    public function __construct(
        private readonly OrgService $orgs,
        private readonly OrgSubscriptionService $subscriptions,
        private readonly OrgActivityLogger $activity,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $rows = $this->orgs->paginate($request->only(['search', 'state']), $perPage);

        $rows->getCollection()->transform(function (Org $org) {
            $current = $org->currentSubscription();
            $org->setAttribute('current_subscription', $current ? [
                'id' => $current->id,
                'status' => $current->status,
                'package' => $current->package?->name,
                'dt_expire' => optional($current->dt_expire)->toDateString(),
                'is_usable' => $current->isUsable(),
            ] : null);

            return $org;
        });

        return $this->paginated($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'state' => ['sometimes', 'string', 'in:active,inactive,archive'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $org = $this->orgs->create($data, $actor);
        $this->activity->administrative($org->org_id, null, 'org_created', 'success', null, ['name' => $org->name], $actor);

        return $this->created($org, 'Organization created successfully');
    }

    public function show(Org $org): JsonResponse
    {
        $current = $org->currentSubscription();

        return $this->success([
            'organization' => $org->loadCount('accounts'),
            'accounts' => $org->accounts()->orderBy('email')->get(),
            'current_subscription' => $current ? $this->subscriptions->payload($current) : null,
            'history' => $org->subscriptions()->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function update(Request $request, Org $org): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:150'],
            'state' => ['sometimes', 'string', 'in:active,inactive,archive'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $updated = $this->orgs->update($org, $data, $actor);
        $this->activity->administrative($org->org_id, null, 'org_updated', 'success', null, ['changes' => array_keys($data)], $actor);

        return $this->success($updated, 'Organization updated successfully');
    }

    public function destroy(Request $request, Org $org): JsonResponse
    {
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $archived = $this->orgs->archive($org, $actor);
        $this->activity->administrative($org->org_id, null, 'org_archived', 'success', null, [], $actor);

        return $this->success($archived, 'Organization archived successfully');
    }

    public function toggleActive(Request $request, Org $org): JsonResponse
    {
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $state = $org->state === 'active' ? 'inactive' : 'active';
        $updated = $this->orgs->update($org, ['state' => $state], $actor);
        $this->activity->administrative($org->org_id, null, 'org_status_changed', 'success', null, ['state' => $state], $actor);

        return $this->success($updated, 'Organization status updated');
    }
}
