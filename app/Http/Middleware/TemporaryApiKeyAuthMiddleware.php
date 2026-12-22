<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TemporaryApiKeyAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Admin routes use Basic auth separately; partner routes use org auth.
        if ($request->is('api/admin/*') || $request->is('api/partner/*') || $request->is('admin/*')) {
            return $next($request);
        }

        $keyHeader = (string) config('access.auth_header_key', 'X-Api-Key');
        $emailHeader = (string) config('access.auth_header_email', 'X-User-Email');
        $expected = (string) config('access.static_api_key', '');

        $provided = (string) $request->header($keyHeader, '');
        $email = trim(strtolower((string) $request->header($emailHeader, '')));

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'status' => 401,
                'code' => 'INVALID_API_KEY',
                'message' => 'Invalid or missing API key.',
                'data' => (object) [],
            ], 401);
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'status' => 400,
                'code' => 'INVALID_USER_EMAIL',
                'message' => 'A valid user email header is required.',
                'data' => (object) [],
            ], 400);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return response()->json([
                'status' => 403,
                'code' => 'USER_NOT_ACTIVE',
                'message' => 'A valid active user account is required.',
                'data' => (object) [],
            ], 403);
        }

        $request->attributes->set('auth_email', strtolower((string) $user->email));
        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}
