<?php

declare(strict_types=1);

namespace App\Queries\Gaming;

use App\Models\PlayStationGame;
use App\Models\PlayStationGameImage;
use App\Models\PlayStationSession;
use App\Models\SleepModeTrack;
use App\Services\PlayStation\PsnPresenceService;
use Illuminate\Support\Facades\Storage;

final class PlayStationIndexQuery
{
    public function __construct(
        private readonly PsnPresenceService $presenceService,
    ) {}

    /** @return array<string, mixed> */
    public function handle(string $sort, ?string $platform, string $search, bool $completed = false): array
    {
        $baseQuery = PlayStationGame::query();

        if ($platform) {
            $baseQuery->where('platform', $platform);
        }

        if ($completed) {
            $baseQuery->where('backlog_status', 'completed');
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%");
            });
        }

        $totalFromPsn = (int) (clone $baseQuery)
            ->where('psn_total_minutes', '>', 0)
            ->sum('psn_total_minutes');

        $totalFromSessions = (int) (clone $baseQuery)
            ->where(fn ($q) => $q->whereNull('psn_total_minutes')->orWhere('psn_total_minutes', 0))
            ->join('play_station_sessions', 'play_station_games.id', '=', 'play_station_sessions.play_station_game_id')
            ->whereRaw('(play_station_games.released_at IS NULL OR play_station_sessions.started_at >= play_station_games.released_at)')
            ->sum('play_station_sessions.duration_minutes');

        $totalHours = round(($totalFromPsn + $totalFromSessions) / 60, 1);
        $totalGames = (clone $baseQuery)->count();
        $totalSessions = (clone $baseQuery)->sum('sessions');

        $calculatedMinutesSql = '
            CASE WHEN psn_total_minutes > 0 THEN psn_total_minutes
            ELSE (
                SELECT COALESCE(SUM(ps.duration_minutes), 0)
                FROM play_station_sessions ps
                WHERE ps.play_station_game_id = play_station_games.id
                AND (play_station_games.released_at IS NULL OR ps.started_at >= play_station_games.released_at)
            ) END
        ';

        $latestSessionSql = '(SELECT MAX(ps.started_at) FROM play_station_sessions ps WHERE ps.play_station_game_id = play_station_games.id)';

        $roiSql = "CASE WHEN price IS NOT NULL AND price > 0 AND ({$calculatedMinutesSql}) > 0
            THEN price / (({$calculatedMinutesSql}) / 60.0)
            ELSE 999999 END";

        $sorted = match ($sort) {
            'name' => (clone $baseQuery)->orderBy('name'),
            'last_played' => (clone $baseQuery)->orderByRaw("{$latestSessionSql} DESC")->orderByDesc('last_played_at'),
            'completion' => (clone $baseQuery)->orderByDesc('completion_percentage'),
            'roi' => (clone $baseQuery)->orderByRaw("{$roiSql} ASC"),
            default => (clone $baseQuery)->orderByRaw("{$calculatedMinutesSql} DESC"),
        };

        $games = $sorted->withCount([
            'trophyList',
            'trophyList as earned_trophy_count' => fn ($q) => $q->where('is_earned', true),
        ])->withSum(['playSessions as filtered_minutes' => fn ($q) => $q->whereRaw(
            '(play_station_games.released_at IS NULL OR play_station_sessions.started_at >= play_station_games.released_at)'
        )], 'duration_minutes')
            ->addSelect([
                'latest_session_started_at' => PlayStationSession::select('started_at')
                    ->whereColumn('play_station_game_id', 'play_station_games.id')
                    ->latest('started_at')
                    ->limit(1),
                'latest_session_ended_at' => PlayStationSession::select('ended_at')
                    ->whereColumn('play_station_game_id', 'play_station_games.id')
                    ->latest('started_at')
                    ->limit(1),
            ])
            ->paginate(24)->withQueryString();

        $recentSessions = PlayStationSession::with('game')
            ->whereHas('game')
            ->latest('started_at')
            ->limit(5)
            ->get();

        $fallbacks = ['ps1.jpg', 'ps2.webp', 'ps3.jpg', 'ps4.jpg', 'ps5.jpg'];
        $sleepItems = PlayStationGame::orderByRaw("{$calculatedMinutesSql} DESC")
            ->get(['id', 'name', 'display_name', 'platform', 'image_url', 'hours', 'completion_percentage', 'last_played_at'])
            ->map(fn ($g) => [
                'title' => $g->label,
                'platform' => $g->platform,
                'image_url' => $g->image_url ?? '/images/playstation/'.$fallbacks[$g->id % 5],
                'has_cover' => $g->image_url !== null,
                'hours' => round((float) $g->hours, 1),
                'completion' => round((float) $g->completion_percentage, 0),
                'last_played' => $g->last_played_at?->format('d M Y'),
                'url' => route('playstation.show', $g),
            ]);

        $galleryItems = PlayStationGameImage::with('game:id,name,display_name,platform')
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($img) => [
                'image_url' => $img->url,
                'game_title' => $img->game->label,
                'caption' => $img->caption,
                'url' => route('playstation.show', $img->game),
            ]);

        $audioTracks = SleepModeTrack::orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($t) => [
                'title' => $t->displayTitle(),
                'game_name' => $t->game_name,
                'url' => Storage::url($t->path),
            ])->values()->all();

        try {
            $currentGame = $this->presenceService->getCurrentGame();
        } catch (\Throwable) {
            $currentGame = null;
        }

        return compact(
            'games', 'sort', 'platform', 'search', 'completed',
            'totalHours', 'totalGames', 'totalSessions',
            'recentSessions', 'sleepItems', 'galleryItems', 'audioTracks', 'currentGame',
        );
    }
}
