<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the customer role (now the default for self-registered accounts) and drop the campus-only major column.
     */
    public function up(): void
    {
        $this->changeRoleColumn(['admin', 'seller', 'customer'], 'customer');

        if (Schema::hasColumn('users', 'major')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('major');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'major')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('major', 100)->nullable();
            });
        }

        $this->changeRoleColumn(['admin', 'seller'], 'seller');
    }

    /**
     * Laravel's PostgreSQL grammar cannot alter an enum column in place, so PostgreSQL swaps the check constraint directly.
     *
     * @param  list<string>  $roles
     */
    private function changeRoleColumn(array $roles, string $default): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            Schema::table('users', function (Blueprint $table) use ($roles, $default): void {
                $table->enum('role', $roles)->default($default)->change();
            });

            return;
        }

        $allowed = implode(', ', array_map(fn (string $role): string => DB::getPdo()->quote($role), $roles));

        DB::statement('alter table users drop constraint if exists users_role_check');
        DB::statement("alter table users add constraint users_role_check check (role in ({$allowed}))");
        DB::statement('alter table users alter column role set default '.DB::getPdo()->quote($default));
    }
};
