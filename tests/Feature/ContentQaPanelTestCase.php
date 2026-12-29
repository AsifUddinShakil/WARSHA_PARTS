<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

abstract class ContentQaPanelTestCase extends TestCase
{
    use RefreshDatabase;

    protected function adminUser(): User
    {
        $now = now()->toDateTimeString();
        $id = DB::table('users')->insertGetId([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'name_en' => 'Panel Admin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $user = User::query()->findOrFail($id);
        $roleId = DB::table('roles')->insertGetId([
            'code' => 'super_admin',
            'name' => 'Super Admin',
            'description' => null,
            'priority' => 500,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('account_roles')->insert([
            'email' => strtolower($user->email),
            'role_id' => $roleId,
            'is_active' => 1,
            'assigned_by' => 'test',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $user;
    }
}
