<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\Org;
use App\Models\OrgAccount;
use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrgAccountAdminApiController extends ResponseController
{
    public function __construct(
        private readonly OrgService $orgs,
        private readonly OrgActivityLogger $activity,
    ) {}

    public function index(Request $request, Org $org): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));

        return $this->paginated($this->orgs->accounts($org, $request->only(['search', 'enable']), $perPage));
    }

    public function store(Request $request, Org $org): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150', 'unique:org_accounts,email'],
            'name' => ['nullable', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'enable' => ['sometimes', 'boolean'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $account = $this->orgs->createAccount($org, $data, $actor);
        $this->activity->administrative($org->org_id, null, 'org_account_created', 'success', null, ['email' => $account->email], $actor);

        return $this->created($account, 'Organization account created successfully');
    }

    public function update(Request $request, Org $org, int $account): JsonResponse
    {
        $row = OrgAccount::query()->where('org_id', $org->org_id)->findOrFail($account);

        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:30'],
            'enable' => ['sometimes', 'boolean'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $updated = $this->orgs->updateAccount($row, $data, $actor);
        $this->activity->administrative($org->org_id, null, 'org_account_updated', 'success', null, ['email' => $row->email], $actor);

        return $this->success($updated, 'Organization account updated successfully');
    }

    public function destroy(Request $request, Org $org, int $account): JsonResponse
    {
        $row = OrgAccount::query()->where('org_id', $org->org_id)->findOrFail($account);
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $disabled = $this->orgs->disableAccount($row, $actor);
        $this->activity->administrative($org->org_id, null, 'org_account_disabled', 'success', null, ['email' => $row->email], $actor);

        return $this->success($disabled, 'Organization account disabled successfully');
    }
}
