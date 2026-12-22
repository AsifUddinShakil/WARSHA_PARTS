<?php

namespace App\Services\Access;

use App\Models\AccessOverride;
use App\Models\AccountRole;
use App\Models\CountryPolicy;
use App\Models\GeoIpCache;
use App\Models\Subscription;
use App\Models\User;
use GeoIp2\Database\Reader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class AccessContextResolver
{
    public function __construct(private readonly ServiceResolver $services) {}

    public function resolve(Request $request): AccessContext
    {
        $routeName = $request->route()?->getName();
        $service = $this->services->resolve($routeName, $request->method(), $request->path());

        $ctx = new AccessContext;
        $ctx->email = $this->normalizeEmail($request->attributes->get('auth_email') ?? $request->header(config('access.auth_header_email')) ?? $request->input('account'));
        $ctx->ip = $this->clientIp($request);
        $ctx->routeName = $routeName;
        $ctx->serviceKey = $service['service_key'];
        $ctx->serviceName = $service['service_name'];

        if ($ctx->email) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$ctx->email])
                ->where('is_active', true)
                ->first();

            if (! $user) {
                $ctx->deniedBy = 'user';
                $ctx->denyCode = 'USER_NOT_ACTIVE';
                $ctx->denyMessage = 'A valid active user account is required.';

                return $ctx;
            }
        }

        $ctx->override = $this->resolveOverride($ctx->email);
        $ctx->roles = $this->resolveRoles($ctx->email);
        $ctx->roleProfile = $this->resolveRoleProfile($ctx->roles);
        [$ctx->countryCode, $ctx->countrySource] = $this->resolveCountry($ctx->ip, $request);

        return $ctx;
    }

    public function normalizeEmail(mixed $email): ?string
    {
        $email = is_string($email) ? trim(strtolower($email)) : null;

        return $email !== '' ? $email : null;
    }

    public function clientIp(Request $request): ?string
    {
        $ip = $request->ip();

        return $ip ? trim($ip) : null;
    }

    public function resolveOverride(?string $email): ?object
    {
        if (! $email || ! Schema::hasTable('access_overrides')) {
            return null;
        }

        return Cache::remember('access:override:'.sha1($email), 300, function () use ($email) {
            return AccessOverride::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        });
    }

    public function resolveRoles(?string $email): array
    {
        if (! $email || ! Schema::hasTable('account_roles') || ! Schema::hasTable('roles')) {
            return [];
        }

        return Cache::remember('access:roles:'.sha1($email), 300, function () use ($email) {
            return AccountRole::query()
                ->join('roles', 'roles.id', '=', 'account_roles.role_id')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('account_roles.is_active', 1)
                ->where('roles.is_active', 1)
                ->orderByDesc('roles.priority')
                ->pluck('roles.code')
                ->values()
                ->all();
        });
    }

    public function resolveRoleProfile(array $roles): ?string
    {
        if (empty($roles)) {
            return 'default';
        }
        $priority = config('access.role_priority', []);
        $best = 'default';
        $bestScore = -1;
        foreach ($roles as $role) {
            $score = (int) ($priority[$role] ?? 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $role;
            }
        }

        return $best;
    }

    public function resolveCountry(?string $ip, Request $request): array
    {
        if (! $ip) {
            return [null, 'missing'];
        }

        if (config('access.trust_cloudflare_ip_header')) {
            $cf = strtoupper(trim((string) $request->header('CF-IPCountry')));
            if (preg_match('/^[A-Z]{2}$/', $cf)) {
                return [$cf, 'cloudflare'];
            }
        }

        $cached = Schema::hasTable('geoip_cache') ? GeoIpCache::query()->find($ip) : null;
        if ($cached && $cached->country_code) {
            $resolvedAt = $cached->resolved_at ? Carbon::parse($cached->resolved_at) : null;
            if ($resolvedAt && $resolvedAt->greaterThan(now()->subDay())) {
                return [strtoupper($cached->country_code), 'cache'];
            }
        }

        $code = $this->lookupCountryByMmdb($ip);
        $source = $code ? 'mmdb' : 'unknown';
        if (Schema::hasTable('geoip_cache')) {
            GeoIpCache::query()->updateOrCreate(
                ['ip' => $ip],
                ['country_code' => $code, 'source' => $source, 'resolved_at' => now()->toDateTimeString()]
            );
        }

        return [$code, $source];
    }

    private function lookupCountryByMmdb(string $ip): ?string
    {
        $path = (string) config('access.geoip_db_path');
        if (! $path || ! is_file($path) || ! class_exists(Reader::class)) {
            // Fallback for local/private/testing environments.
            if (in_array($ip, ['127.0.0.1', '::1'], true)) {
                return 'SA';
            }

            return null;
        }
        try {
            $reader = new Reader($path);
            $record = $reader->country($ip);
            $code = strtoupper((string) ($record->country->isoCode ?? ''));

            return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function isCountryAllowed(?string $countryCode): bool
    {
        if (! $countryCode || ! Schema::hasTable('country_policies')) {
            return false;
        }

        return (bool) CountryPolicy::query()->where('code', strtoupper($countryCode))->where('is_active', 1)->exists();
    }

    public function subscriptionAccess(string $email, string $serviceKey): array
    {
        if (! Schema::hasTable('subscriptions') || ! Schema::hasTable('api_services')) {
            return ['allowed' => false, 'type' => 'none', 'granted_via' => null, 'expired' => false];
        }

        $today = now()->toDateString();
        $base = Subscription::query()
            ->whereRaw('LOWER(account) = ?', [strtolower($email)])
            ->where('subscriptions.is_active', 1);

        $direct = (clone $base)
            ->where('subscriptions.service_key', $serviceKey)
            ->orderByDesc('subscriptions.dt_expire')
            ->first();
        if ($direct) {
            $expiresAt = $direct->dt_expire instanceof \DateTimeInterface
                ? $direct->dt_expire->format('Y-m-d')
                : (string) $direct->dt_expire;
            if ($expiresAt >= $today) {
                return ['allowed' => true, 'type' => 'direct', 'granted_via' => $direct->service_key, 'expired' => false];
            }
            // direct exists but expired; keep looking for inherited valid then report expired
            $expired = true;
        } else {
            $expired = false;
        }

        // inherited: account has a direct active parent grant, and an active parent->child dependency exists
        $inherited = (clone $base)
            ->join('api_service_dependencies as d', function ($j) use ($serviceKey) {
                $j->on('d.parent_service_key', '=', 'subscriptions.service_key')
                    ->where('d.child_service_key', '=', $serviceKey)
                    ->where('d.is_active', '=', 1);
            })
            ->where('subscriptions.dt_expire', '>=', $today)
            ->orderByDesc('subscriptions.dt_expire')
            ->select('subscriptions.*', 'd.parent_service_key as granted_via')
            ->first();

        if ($inherited) {
            return ['allowed' => true, 'type' => 'inherited', 'granted_via' => $inherited->granted_via, 'expired' => false];
        }

        // check expired inherited
        $expiredInherited = Subscription::query()
            ->whereRaw('LOWER(account) = ?', [strtolower($email)])
            ->where('subscriptions.is_active', 1)
            ->join('api_service_dependencies as d', function ($j) use ($serviceKey) {
                $j->on('d.parent_service_key', '=', 'subscriptions.service_key')
                    ->where('d.child_service_key', '=', $serviceKey)
                    ->where('d.is_active', '=', 1);
            })
            ->where('subscriptions.dt_expire', '<', $today)
            ->exists();

        return ['allowed' => false, 'type' => 'none', 'granted_via' => null, 'expired' => $expired || $expiredInherited];
    }
}
