<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('plots', function (Blueprint $table): void {
            $table->integer('capacity')->change();
        });
        Schema::table('activities', function (Blueprint $table): void {
            $table->integer('quota')->nullable()->change();
        });

        DB::statement('ALTER TABLE plots ADD CONSTRAINT plots_capacity_unsigned_check CHECK (capacity BETWEEN 0 AND 65535)');
        DB::statement('ALTER TABLE activities ADD CONSTRAINT activities_quota_unsigned_check CHECK (quota BETWEEN 0 AND 65535)');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE plots DROP CONSTRAINT plots_capacity_unsigned_check');
        DB::statement('ALTER TABLE activities DROP CONSTRAINT activities_quota_unsigned_check');

        // PostgreSQL will reject the rollback if any stored value exceeds smallint.
        Schema::table('plots', function (Blueprint $table): void {
            $table->smallInteger('capacity')->change();
        });
        Schema::table('activities', function (Blueprint $table): void {
            $table->smallInteger('quota')->nullable()->change();
        });
    }
};
