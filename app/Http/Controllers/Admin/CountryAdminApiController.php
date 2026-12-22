<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\CountryPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CountryAdminApiController extends ResponseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $search = trim((string) $request->query('search', $request->query('q', '')));
        $status = (string) $request->query('status', '');

        $rows = CountryPolicy::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('code', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', 1))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', 0))
            ->orderBy('name_en')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function show(string $code): JsonResponse
    {
        return $this->success(CountryPolicy::query()->findOrFail(strtoupper($code)));
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $data = $request->validate([
            'name_en' => ['sometimes', 'required', 'string', 'max:100'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $country = CountryPolicy::query()->findOrFail(strtoupper($code));

        if (array_key_exists('is_active', $data)) {
            $country->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('name_en', $data)) {
            $country->name_en = $data['name_en'];
        }
        if (array_key_exists('name_ar', $data)) {
            $country->name_ar = $data['name_ar'];
        }

        $country->updated_by = (string) $request->attributes->get('admin_user', 'admin');
        $country->updated_at = now()->toDateTimeString();
        $country->save();

        Cache::forget('access:countries:active');

        return $this->success($country, 'Country policy updated');
    }

    public function toggle(Request $request, string $code): JsonResponse
    {
        $country = CountryPolicy::query()->findOrFail(strtoupper($code));
        $country->is_active = ! $country->is_active;
        $country->updated_by = (string) $request->attributes->get('admin_user', 'admin');
        $country->updated_at = now()->toDateTimeString();
        $country->save();

        Cache::forget('access:countries:active');

        return $this->success($country, 'Country policy toggled');
    }
}
