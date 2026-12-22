<?php

namespace App\Services\Parts;

use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActorResolver
{
    public function requireEmail(Request $request): string
    {
        $user = $this->resolveUser($request);

        if (! $user) {
            throw new HttpResponseException(response()->json([
                'status' => 403,
                'message' => 'A valid active user is required for this action.',
                'data' => (object) [],
            ], 403));
        }

        return strtolower((string) $user->email);
    }

    public function optionalEmail(Request $request): ?string
    {
        $user = $this->resolveUser($request);

        return $user ? strtolower((string) $user->email) : null;
    }

    private function resolveUser(Request $request): ?User
    {
        $requestUser = $request->attributes->get('auth_user');
        if ($requestUser instanceof User && $requestUser->is_active) {
            return $requestUser;
        }

        $email = strtolower(trim((string) ($request->attributes->get('auth_email') ?? '')));
        if ($email !== '') {
            return User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('is_active', true)
                ->first();
        }

        $authUser = Auth::user();

        return $authUser instanceof User && $authUser->is_active ? $authUser : null;
    }
}
