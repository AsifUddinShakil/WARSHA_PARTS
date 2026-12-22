<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminBasicAuthMiddleware
{
    private const WEAK_PASSWORDS = ['admin', 'admin123', 'password', 'change-me'];

    public function handle(Request $request, Closure $next): Response
    {
        $allowedIps = config('access.admin_allowed_ips', []);
        if (! empty($allowedIps) && ! in_array($request->ip(), $allowedIps, true)) {
            return $this->deny($request, 403, 'FORBIDDEN', 'This IP is not allowed to access the admin API.');
        }

        $user = (string) config('access.admin_user', 'admin');
        $pass = (string) config('access.admin_password', 'admin');
        $has = hash_equals($user, (string) $request->getUser()) && hash_equals($pass, (string) $request->getPassword());

        if (! $has) {
            if ($request->is('api/*')) {
                return $this->deny($request, 401, 'UNAUTHENTICATED', 'Basic authentication is required.')
                    ->header('WWW-Authenticate', 'Basic realm="Warsha Admin"');
            }

            return response('Authentication required.', 401, ['WWW-Authenticate' => 'Basic realm="Warsha Admin"']);
        }

        if (app()->isProduction() && in_array(strtolower($pass), self::WEAK_PASSWORDS, true)) {
            return $this->deny($request, 403, 'WEAK_ADMIN_CREDENTIALS', 'Admin credentials must be changed before production use.');
        }

        $request->attributes->set('admin_user', $request->getUser());

        return $next($request);
    }

    private function deny(Request $request, int $status, string $code, string $message): Response
    {
        if ($request->is('api/*')) {
            return response()->json([
                'status' => $status,
                'code' => $code,
                'message' => $message,
                'data' => (object) [],
            ], $status);
        }

        return response($message, $status);
    }
}
