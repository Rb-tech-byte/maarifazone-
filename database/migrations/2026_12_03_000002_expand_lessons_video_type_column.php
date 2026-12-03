<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lessons') && Schema::hasColumn('lessons', 'video_type')) {
            $driver = DB::getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement("ALTER TABLE `lessons` MODIFY COLUMN `video_type` VARCHAR(32) NOT NULL DEFAULT 'upload'");
            }
        }
    }

    public function down(): void
    {
        // Keep flexible VARCHAR(32) on rollback to prevent truncating 'vault' rows
    }
};

