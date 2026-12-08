<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spotify_playlists', function (Blueprint $table) {
            $table->string('playlist_type', 20)->default('top_tracks')->after('spotify_playlist_id');
            $table->json('seed_info')->nullable()->after('url');
            $table->json('raw_tracks')->nullable()->after('seed_info');
        });
    }

    public function down(): void
    {
        Schema::table('spotify_playlists', function (Blueprint $table) {
            $table->dropColumn(['playlist_type', 'seed_info', 'raw_tracks']);
        });
    }
};
