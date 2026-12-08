<?php

declare(strict_types=1);

use App\Http\Controllers\Music\AlbumController;
use App\Http\Controllers\Music\ArtistController;
use App\Http\Controllers\Music\ImportSpotifyHistoryController;
use App\Http\Controllers\Music\MusicDashboardController;
use App\Http\Controllers\Music\MusicStatsController;
use App\Http\Controllers\Music\ObsessionController;
use App\Http\Controllers\Music\PlayTimeContextController;
use App\Http\Controllers\Music\SpotifyDiscoveryPlaylistController;
use App\Http\Controllers\Music\SpotifyPlaylistController;
use App\Http\Controllers\Music\TrackController;
use App\Http\Controllers\Music\TrackGameController;
use App\Http\Controllers\Spotify\SpotifyAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/spotify/auth', [SpotifyAuthController::class, 'redirect'])->name('spotify.auth');
Route::get('/callback/spotify', [SpotifyAuthController::class, 'callback'])->name('spotify.callback');
Route::post('/spotify/disconnect', [SpotifyAuthController::class, 'disconnect'])->name('spotify.disconnect');

Route::prefix('music')->name('music.')->middleware('spotify.connected')->group(function () {
    Route::get('/', [MusicDashboardController::class, 'index'])->name('index');
    Route::post('/sync', [MusicDashboardController::class, 'sync'])->name('sync');
    Route::get('/stats', [MusicStatsController::class, 'index'])->name('stats');
    Route::get('/import', [ImportSpotifyHistoryController::class, 'index'])->name('import.index');
    Route::post('/import', [ImportSpotifyHistoryController::class, 'store'])->name('import.store');
    Route::get('/import/{import}/progress', [ImportSpotifyHistoryController::class, 'progress'])->name('import.progress');
    Route::get('/tracks/{track}', [TrackController::class, 'show'])->name('tracks.show');
    Route::patch('/tracks/{track}', [TrackController::class, 'update'])->name('tracks.update');
    Route::post('/tracks/{track}/obsession', [ObsessionController::class, 'toggle'])->name('tracks.obsession');
    Route::put('/tracks/{track}/game', [TrackGameController::class, 'update'])->name('tracks.game.update');
    Route::delete('/tracks/{track}/game', [TrackGameController::class, 'destroy'])->name('tracks.game.destroy');
    Route::post('/playlists', [SpotifyPlaylistController::class, 'store'])->name('playlists.store');
    Route::post('/playlists/discovery', [SpotifyDiscoveryPlaylistController::class, 'store'])->name('playlists.discovery.store');
    Route::get('/playlists/{playlist}', [SpotifyPlaylistController::class, 'show'])->name('playlists.show');
    Route::delete('/playlists/{playlist}', [SpotifyPlaylistController::class, 'destroy'])->name('playlists.destroy');
    Route::get('/albums/{album}', [AlbumController::class, 'show'])->name('albums.show');
    Route::get('/artists/{artist}', [ArtistController::class, 'show'])->name('artists.show');
    Route::patch('/plays/{play}/time-context', [PlayTimeContextController::class, 'update'])->name('plays.time-context');
});
