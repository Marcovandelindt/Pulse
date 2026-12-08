<?php

declare(strict_types=1);

namespace App\Actions\Media\Tv;

use App\Models\TvEpisode;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

final class BulkMarkEpisodesWatched
{
    /** @param Collection<int, TvEpisode> $episodes */
    public function handle(Collection $episodes, ?Carbon $watchedAt, bool $yearOnly, bool $monthYearOnly = false): int
    {
        if ($episodes->isEmpty()) {
            return 0;
        }

        $count = 0;
        foreach ($episodes as $episode) {
            $episode->watches()->create([
                'watched_at'      => $watchedAt,
                'year_only'       => $yearOnly,
                'month_year_only' => $monthYearOnly,
            ]);
            $count++;
        }

        $episodes->groupBy('tv_season_id')->each(function (Collection $seasonEpisodes): void {
            $episode = $seasonEpisodes->first();
            if ($episode === null) {
                return;
            }
            $episode->season->updateProgress();
        });

        $episodes->first()->season->loadMissing('series');
        $episodes->first()->season->series->recordWatch();

        return $count;
    }
}
