<?php

namespace App\Services\Access;

use App\Models\ApiService;
use Illuminate\Support\Str;

class ServiceResolver
{
    public function resolve(?string $routeName, string $method, string $path): array
    {
        if ($routeName) {
            $db = ApiService::query()->where('route_name', $routeName)->where('is_active', true)->first();
            if ($db) {
                return ['service_key' => $db->service_key, 'service_name' => $db->service_name];
            }
            $map = config('access.service_map', []);
            if (is_array($map) && isset($map[$routeName]) && is_array($map[$routeName])) {
                return $map[$routeName];
            }

            return ['service_key' => str_replace('.', '_', $routeName), 'service_name' => Str::headline(str_replace('.', ' ', $routeName))];
        }

        return ['service_key' => strtolower($method).'_'.str_replace(['/', '-', '.'], '_', trim($path, '/')), 'service_name' => Str::headline($method.' '.$path)];
    }
}
