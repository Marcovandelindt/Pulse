<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tv_episodes', function (Blueprint $table) {
            $table->string('still_path')->nullable()->after('vote_average');
        });
    }

    public function down(): void
    {
        Schema::table('tv_episodes', function (Blueprint $table) {
            $table->dropColumn('still_path');
        });
    }
};
