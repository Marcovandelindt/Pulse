<?php

declare(strict_types=1);

namespace App\Http\Controllers\Media\Tv;

use App\Http\Controllers\Controller;
use App\Models\EpisodeWatch;
use App\Models\TvSeries;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class TvWatchHistoryController extends Controller
{
    public function index(Request $request, TvSeries $series): View
    {
        $seasonId = $request->query('season');

        $query = EpisodeWatch::query()
            ->join('tv_episodes', 'episode_watches.tv_episode_id', '=', 'tv_episodes.id')
            ->join('tv_seasons', 'tv_episodes.tv_season_id', '=', 'tv_seasons.id')
            ->where('tv_seasons.tv_series_id', $series->id)
            ->select('episode_watches.*')
            ->with(['episode.season'])
            ->orderByRaw('episode_watches.watched_at IS NULL, episode_watches.watched_at DESC')
            ->orderByDesc('episode_watches.created_at');

        if ($seasonId) {
            $query->where('tv_seasons.id', $seasonId);
        }

        $watches = $query->paginate(50)->withQueryString();
        $seasons = $series->seasons->where('season_number', '>', 0)->sortBy('season_number');

        return view('pages.tv.watches', compact('series', 'watches', 'seasons', 'seasonId'));
    }

    public function global(Request $request): View
    {
        $seriesId = $request->query('series');

        $query = EpisodeWatch::query()
            ->join('tv_episodes', 'episode_watches.tv_episode_id', '=', 'tv_episodes.id')
            ->join('tv_seasons', 'tv_episodes.tv_season_id', '=', 'tv_seasons.id')
            ->join('tv_series', 'tv_seasons.tv_series_id', '=', 'tv_series.id')
            ->select('episode_watches.*')
            ->with(['episode.season.series'])
            ->orderByRaw('episode_watches.watched_at IS NULL, episode_watches.watched_at DESC')
            ->orderByDesc('episode_watches.created_at');

        if ($seriesId) {
            $query->where('tv_series.id', $seriesId);
        }

        $watches    = $query->paginate(50)->withQueryString();
        $allSeries  = TvSeries::orderBy('name')->get(['id', 'name', 'name_en']);

        return view('pages.tv.watches-global', compact('watches', 'allSeries', 'seriesId'));
    }
}
