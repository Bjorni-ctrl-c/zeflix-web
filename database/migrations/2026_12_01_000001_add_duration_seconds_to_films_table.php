<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('films', 'duration_seconds')) {
            Schema::table('films', function (Blueprint $table) {
                $table->unsignedTinyInteger('duration_seconds')->default(0)->after('duration_minutes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('films', 'duration_seconds')) {
            Schema::table('films', function (Blueprint $table) {
                $table->dropColumn('duration_seconds');
            });
        }
    }
};
