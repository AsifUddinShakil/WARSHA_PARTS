<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use App\Services\Access\AccessContext;
use App\Services\Org\OrgContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiRequestLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);
        $requestId = (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        $response = null;
        $error = null;
        try {
            $response = $next($request);

            return $response;
        } catch (Throwable $e) {
            $error = $e;
            throw $e;
        } finally {
            $this->write($request, $response, $start, $requestId, $error);
        }
    }

    private function write(Request $request, ?Response $response, int $start, string $requestId, ?Throwable $error): void
    {
        try {
            $status = $response?->getStatusCode() ?? 500;
            $body = $response?->getContent();
            if ($body === false) {
                $body = null;
            }
            $max = (int) config('access.log_max_response_bytes', 65536);
            if (is_string($body) && strlen($body) > $max) {
                $body = substr($body, 0, $max).'...[truncated]';
            }

            $ctx = $request->attributes->get('access_context');
            if (! $ctx instanceof AccessContext) {
                $ctx = new AccessContext;
            }

            $org = $request->attributes->get('org_context');
            $isOrg = $org instanceof OrgContext;
            $serviceKey = $ctx->serviceKey ?? ($isOrg ? $org->serviceKey : null);

            ApiRequestLog::query()->create([
                'request_id' => $requestId,
                'realm' => $isOrg ? 'org' : 'platform',
                'service_name' => $ctx->serviceName,
                'service_key' => $serviceKey,
                'route_name' => $ctx->routeName ?? $request->route()?->getName(),
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'country_code' => $ctx->countryCode,
                'account' => $ctx->email ?? ($isOrg ? $org->account->email : null),
                'org_id' => $isOrg ? $org->org->org_id : null,
                'org_account_email' => $isOrg ? $org->account->email : null,
                'org_subscription_id' => $isOrg ? $org->subscription->id : null,
                'roles' => $ctx->roles ?: null,
                'role_profile' => $ctx->roleProfile,
                'payload' => $this->mask($request->except([])),
                'response' => $body,
                'status_code' => $status,
                'denied_by' => $ctx->deniedBy,
                'deny_code' => $ctx->denyCode,
                'bypassed_rules' => $ctx->bypassedRules ?: null,
                'override_id' => $ctx->override?->id ?? null,
                'subscription_access_type' => $ctx->subscriptionAccessType,
                'granted_via_service_key' => $ctx->grantedViaServiceKey,
                'duration_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
                'request_bytes' => strlen((string) $request->getContent()),
                'response_bytes' => strlen((string) ($response?->getContent() ?? '')),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                'error' => $error ? (get_class($error).': '.$error->getMessage()) : null,
                'created_at' => now()->toDateTimeString(),
            ]);
        } catch (Throwable $e) {
            // never break API
            report($e);
        }

        if ($response) {
            $response->headers->set('X-Request-Id', $requestId);
        }
    }

    private function mask(array $data): array
    {
        $maskKeys = array_map('strtolower', (array) config('access.mask_keys', []));
        $out = [];
        foreach ($data as $k => $v) {
            $key = strtolower((string) $k);
            if (in_array($key, $maskKeys, true)) {
                $out[$k] = '***';
            } elseif (is_array($v)) {
                $out[$k] = $this->mask($v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
