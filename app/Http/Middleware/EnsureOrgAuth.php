<?php

namespace App\Http\Middleware;

use App\Services\Org\OrgAccessService;
use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgQuotaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrgAuth
{
    public function __construct(
        private readonly OrgAccessService $access,
        private readonly OrgActivityLogger $activity,
        private readonly OrgQuotaService $quota,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $result = $this->access->authenticate($request);

        if (! isset($result['context'])) {
            $serviceKey = $this->quota->serviceKeyFor($request);

            $this->activity->record(
                $request,
                'auth_denied',
                'failure',
                null,
                $serviceKey,
                (int) $result['status'],
                null,
                null,
                ['code' => $result['code'] ?? 'ORG_AUTH_DENIED']
            );

            return response()->json([
                'status' => (int) $result['status'],
                'code' => $result['code'],
                'message' => $result['message'],
                'data' => (object) [],
            ], (int) $result['status'])->header('X-Request-Id', (string) $request->attributes->get('request_id'));
        }

        $context = $result['context'];
        $request->attributes->set('org_context', $context);
        $request->attributes->set('org_id', $context->org->org_id);
        $request->attributes->set('org_account_email', $context->account->email);
        $request->attributes->set('org_subscription_id', $context->subscription->id);

        return $next($request);
    }
}
