<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'email',
    'password',
    'remember_token',
    'email_verified_at',
    'last_login_at',
    'name_en',
    'name_ar',
    'is_active',
    'org_id',
    'created_at',
    'updated_at',
])]
#[WithoutTimestamps]
class User extends Authenticatable
{
    use HasFactory, SoftDeletes;

    protected $hidden = ['password', 'remember_token'];

    /**
     * created_at / updated_at are varchar columns, so timestamps are set
     * explicitly by services instead of Eloquent.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('email', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('name_ar', 'like', "%{$term}%");
        });
    }

    /**
     * Active role codes assigned to this account (roles are keyed by email).
     *
     * @return array<int, string>
     */
    public function roleCodes(): array
    {
        return DB::table('account_roles')
            ->join('roles', 'roles.id', '=', 'account_roles.role_id')
            ->whereRaw('LOWER(email) = ?', [strtolower((string) $this->email)])
            ->where('account_roles.is_active', 1)
            ->where('roles.is_active', 1)
            ->orderByDesc('roles.priority')
            ->pluck('roles.code')
            ->all();
    }

    public function hasPanelAccess(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $allowed = (array) config('panel.admin_roles', ['super_admin', 'admin']);

        return array_intersect($this->roleCodes(), $allowed) !== [];
    }

    public function isPanelSuperAdmin(): bool
    {
        return in_array('super_admin', $this->roleCodes(), true);
    }
}
