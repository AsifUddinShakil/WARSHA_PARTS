<?php

namespace App\Http\Middleware;

use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgContext;
use App\Services\Org\OrgQuotaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureOrgQuota
{
    public function __construct(
        private readonly OrgQuotaService $quota,
        private readonly OrgActivityLogger $activity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $context = $request->attributes->get('org_context');

        if (! $context instanceof OrgContext) {
            return $next($request);
        }

        $serviceKey = $this->quota->serviceKeyFor($request);

        if (! $serviceKey) {
            return $next($request);
        }

        $context->serviceKey = $serviceKey;

        if (! $this->quota->hasService($context, $serviceKey)) {
            $this->activity->record(
                $request,
                'quota_denied',
                'failure',
                $context,
                $serviceKey,
                403,
                null,
                null,
                ['code' => 'ORG_SERVICE_NOT_GRANTED']
            );

            return $this->deny((string) config('org.messages.service_not_granted'), 'ORG_SERVICE_NOT_GRANTED', $request);
        }

        if (! $this->quota->consumesQuota($request)) {
            return $next($request);
        }

        $idempotencyKey = $this->idempotencyKey($request);
        $replay = $this->quota->replay($context, $serviceKey, $idempotencyKey);

        if ($replay !== null) {
            return response($replay['body'], $replay['status'])
                ->header('Content-Type', 'application/json')
                ->header('Idempotent-Replay', 'true')
                ->header('X-Request-Id', (string) $request->attributes->get('request_id'));
        }

        $reservation = $this->quota->reserve($context, $serviceKey, $idempotencyKey);

        if (! $reservation['allowed']) {
            $this->activity->record(
                $request,
                'quota_denied',
                'failure',
                $context,
                $serviceKey,
                403,
                null,
                null,
                ['code' => $reservation['code'] ?? 'ORG_QUOTA_EXHAUSTED']
            );

            return $this->deny(
                (string) ($reservation['message'] ?? config('org.messages.quota')),
                (string) ($reservation['code'] ?? 'ORG_QUOTA_EXHAUSTED'),
                $request,
                403,
            );
        }

        if (! empty($reservation['idempotent'])) {
            $context->idempotentReplay = true;

            return $next($request);
        }

        $context->quotaRowId = $reservation['row_id'] ?? null;
        $context->quotaBefore = $reservation['before'] ?? null;
        $context->quotaAfter = $reservation['after'] ?? null;
        $context->quotaReserved = $context->quotaBefore !== null;

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $this->refundAndLog($request, $context, $serviceKey, 500, ['error' => $e->getMessage()]);

            throw $e;
        }

        if ($response->getStatusCode() >= 400) {
            $this->refundAndLog($request, $context, $serviceKey, $response->getStatusCode());

            return $response;
        }

        if ($context->quotaReserved) {
            $this->activity->record(
                $request,
                'quota_consumed',
                'success',
                $context,
                $serviceKey,
                $response->getStatusCode(),
                $context->quotaBefore,
                $context->quotaAfter,
                [
                    'idempotency_key' => $idempotencyKey,
                    'response_status' => $response->getStatusCode(),
                    'response_body' => $this->replayBody($response),
                ]
            );
        }

        return $response;
    }

    private function refundAndLog(Request $request, OrgContext $context, string $serviceKey, int $status, array $meta = []): void
    {
        if (! $context->quotaReserved) {
            return;
        }

        $before = $context->quotaBefore;
        $this->quota->refund($context);

        $this->activity->record(
            $request,
            'quota_refunded',
            'failure',
            $context,
            $serviceKey,
            $status,
            $before,
            $context->quotaAfter,
            $meta
        );
    }

    private function deny(string $message, string $code, Request $request, int $status = 403): Response
    {
        return response()->json([
            'status' => $status,
            'code' => $code,
            'message' => $message,
            'data' => (object) [],
        ], $status)->header('X-Request-Id', (string) $request->attributes->get('request_id'));
    }

    private function idempotencyKey(Request $request): ?string
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));

        if ($key === '') {
            return null;
        }

        return strlen($key) > 100 ? sha1($key) : $key;
    }

    private function replayBody(Response $response): ?string
    {
        $body = $response->getContent();

        if (! is_string($body) || $body === '') {
            return null;
        }

        return strlen($body) > 65536 ? null : $body;
    }
}
