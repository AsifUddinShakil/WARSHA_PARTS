<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PanelPasswordCommand extends Command
{
    protected $signature = 'panel:password {email : Account email} {--password= : New password (prompted when omitted)}';

    protected $description = 'Set the password for an admin panel account';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $user = DB::table('users')->where('email', $email)->first();

        if (! $user) {
            $this->error("No user found for {$email}.");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('New password (min 8 characters)'));

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($password),
            'is_active' => 1,
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->info("Password updated for {$email}.");

        return self::SUCCESS;
    }
}
