<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OWNERSHIP_TABLE = 'notifications_migration_ownership';

    public function up(): void
    {
        if (Schema::hasTable('notifications')) {
            return;
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasTable(self::OWNERSHIP_TABLE)) {
            Schema::create(self::OWNERSHIP_TABLE, function (Blueprint $table) {
                $table->id();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::OWNERSHIP_TABLE)) {
            return;
        }

        Schema::dropIfExists(self::OWNERSHIP_TABLE);

        if (! Schema::hasTable('notifications') || DB::table('notifications')->exists()) {
            return;
        }

        Schema::dropIfExists('notifications');
    }
};
