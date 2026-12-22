<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PanelAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower((string) env('PANEL_ADMIN_EMAIL', 'admin@warshaplus.com'));
        $password = (string) env('PANEL_ADMIN_PASSWORD', 'admin123');
        $now = now()->toDateTimeString();

        $existing = DB::table('users')->where('email', $email)->first();

        $payload = [
            'name_en' => 'Panel Admin',
            'is_active' => 1,
            'updated_at' => $now,
        ];

        if (! $existing || empty($existing->password)) {
            $payload['password'] = Hash::make($password);
        }

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update($payload);
        } else {
            DB::table('users')->insert($payload + [
                'email' => $email,
                'created_at' => $now,
            ]);
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('account_roles')) {
            $this->command?->warn('Roles tables missing; skipped panel role assignment.');

            return;
        }

        $roleId = DB::table('roles')->where('code', 'super_admin')->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full access',
                'priority' => 500,
                'is_active' => 1,
                'created_by' => 'seeder',
                'updated_by' => 'seeder',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('account_roles')->updateOrInsert(
            ['email' => $email, 'role_id' => $roleId],
            [
                'is_active' => 1,
                'assigned_by' => 'seeder',
                'reason' => 'Panel admin bootstrap',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $this->command?->info("Panel admin ready: {$email}");
    }
}
