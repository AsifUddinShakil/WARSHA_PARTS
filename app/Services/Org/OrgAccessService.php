<?php

namespace App\Services\Org;

use App\Models\Org;
use App\Models\OrgAccount;
use App\Models\OrgSubscription;
use Illuminate\Http\Request;

class OrgAccessService
{
    /**
     * Resolve an organization request from X-Org-Token + X-Org-Account.
     *
     * @return array{context?: OrgContext, code?: string, message?: string, status?: int}
     */
    public function authenticate(Request $request): array
    {
        $token = trim((string) $request->header((string) config('org.header_token', 'X-Org-Token')));
        $email = strtolower(trim((string) $request->header((string) config('org.header_account', 'X-Org-Account'))));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->deny('INVALID_ORG_ACCOUNT', 'invalid_account', 403);
        }

        $account = OrgAccount::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $account) {
            return $this->deny('INVALID_ORG_ACCOUNT', 'invalid_account', 403);
        }

        if (! $account->enable) {
            return $this->deny('ORG_ACCOUNT_INACTIVE', 'inactive', 403);
        }

        $org = Org::query()->find($account->org_id);

        if (! $org || ! $org->isActive()) {
            return $this->deny('ORG_INACTIVE', 'inactive', 403);
        }

        if ($token === '') {
            return $this->deny('INVALID_ORG_TOKEN', 'invalid_token', 403);
        }

        $subscription = OrgSubscription::query()
            ->where('org_id', $org->org_id)
            ->where('token', $token)
            ->orderByDesc('id')
            ->first();

        if (! $subscription || ! hash_equals((string) $subscription->token, $token)) {
            return $this->deny('INVALID_ORG_TOKEN', 'invalid_token', 403);
        }

        if ($subscription->status !== 'active') {
            return $this->deny('ORG_SUBSCRIPTION_INACTIVE', 'inactive', 403);
        }

        if ($subscription->isExpired()) {
            return $this->deny('ORG_SUBSCRIPTION_EXPIRED', 'expired', 403);
        }

        return ['context' => new OrgContext($org, $account, $subscription)];
    }

    /** @return array{code: string, message: string, status: int} */
    private function deny(string $code, string $messageKey, int $status): array
    {
        return [
            'code' => $code,
            'message' => (string) config('org.messages.'.$messageKey, 'Access denied.'),
            'status' => $status,
        ];
    }
}
