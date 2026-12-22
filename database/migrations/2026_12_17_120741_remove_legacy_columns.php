<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (Schema::hasColumn('orgs', 'legacy_org_id')) {
            if ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS orgs_legacy_org_id_index');
            }
            Schema::table('orgs', function (Blueprint $table) use ($driver): void {
                if ($driver !== 'sqlite') {
                    $table->dropIndex(['legacy_org_id']);
                }
                $table->dropColumn('legacy_org_id');
            });
        }

        if (Schema::hasColumn('org_accounts', 'legacy_email')) {
            if ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS org_accounts_legacy_email_index');
            }
            Schema::table('org_accounts', function (Blueprint $table) use ($driver): void {
                if ($driver !== 'sqlite') {
                    $table->dropIndex(['legacy_email']);
                }
                $table->dropColumn('legacy_email');
            });
        }

        if (Schema::hasColumn('org_activity_logs', 'legacy_ref')) {
            if ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS org_activity_logs_legacy_ref_unique');
            }
            Schema::table('org_activity_logs', function (Blueprint $table) use ($driver): void {
                if ($driver !== 'sqlite') {
                    $table->dropUnique(['legacy_ref']);
                }
                $table->dropColumn('legacy_ref');
            });
        }

        if (Schema::hasColumn('packages', 'legacy_package_id')) {
            if ($driver === 'sqlite') {
                DB::statement('DROP INDEX IF EXISTS packages_legacy_package_id_unique');
            }
            Schema::table('packages', function (Blueprint $table) use ($driver): void {
                if ($driver !== 'sqlite') {
                    $table->dropUnique(['legacy_package_id']);
                }
                $table->dropColumn('legacy_package_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orgs', function (Blueprint $table): void {
            if (! Schema::hasColumn('orgs', 'legacy_org_id')) {
                $table->string('legacy_org_id', 50)->nullable()->index();
            }
        });

        Schema::table('org_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('org_accounts', 'legacy_email')) {
                $table->string('legacy_email', 150)->nullable()->index();
            }
        });

        Schema::table('org_activity_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('org_activity_logs', 'legacy_ref')) {
                $table->string('legacy_ref', 100)->nullable()->unique();
            }
        });

        Schema::table('packages', function (Blueprint $table): void {
            if (! Schema::hasColumn('packages', 'legacy_package_id')) {
                $table->string('legacy_package_id', 50)->nullable()->unique();
            }
        });
    }
};
