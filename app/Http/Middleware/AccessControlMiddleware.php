<?php

namespace App\Http\Middleware;

use App\Services\Access\AccessContextResolver;
use App\Services\Access\AccessPipeline;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccessControlMiddleware
{
    public function __construct(
        private readonly AccessContextResolver $resolver,
        private readonly AccessPipeline $pipeline,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/admin/*') || $request->is('api/partner/*') || $request->is('admin/*') || $request->is('up')) {
            return $next($request);
        }

        $ctx = $this->resolver->resolve($request);
        $ctx = $this->pipeline->evaluate($ctx);
        $request->attributes->set('access_context', $ctx);

        if ($ctx->deniedBy) {
            $status = $ctx->denyCode === 'INVALID_USER_EMAIL' ? 400 : 403;

            return response()->json([
                'status' => $status,
                'code' => $ctx->denyCode,
                'message' => $ctx->denyMessage,
                'data' => [
                    'service_key' => $ctx->serviceKey,
                    'country_code' => $ctx->countryCode,
                    'account' => $ctx->email,
                    'access_type' => $ctx->subscriptionAccessType,
                    'granted_via' => $ctx->grantedViaServiceKey,
                ],
            ], $status)->header('X-Request-Id', (string) $request->attributes->get('request_id'));
        }

        return $next($request);
    }
}
