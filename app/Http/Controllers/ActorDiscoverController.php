<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Person;
use App\Models\TvSeries;
use App\Services\Tmdb\TMDBClient;
use Illuminate\Http\JsonResponse;

final class ActorDiscoverController extends Controller
{
    public function __invoke(Person $person, TMDBClient $client): JsonResponse
    {
        $credits = $client->getWithLanguage("/person/{$person->tmdb_id}/combined_credits", 'en-US');

        $existingMovieIds = Movie::pluck('tmdb_id')->flip();
        $existingTvIds = TvSeries::pluck('tmdb_id')->flip();

        $imageBase = config('tmdb.image_base_url').config('tmdb.poster_sizes.small');

        $excludedGenres = [
            10767, // Talk
            10763, // News
            10764, // Reality
        ];

        $genreNames = [
            28 => 'Action', 12 => 'Adventure', 16 => 'Animation', 35 => 'Comedy',
            80 => 'Crime', 99 => 'Documentary', 18 => 'Drama', 10751 => 'Family',
            14 => 'Fantasy', 36 => 'History', 27 => 'Horror', 10402 => 'Music',
            9648 => 'Mystery', 10749 => 'Romance', 878 => 'Sci-Fi', 53 => 'Thriller',
            10752 => 'War', 37 => 'Western', 10759 => 'Action & Adventure',
            10762 => 'Kids', 10765 => 'Sci-Fi & Fantasy', 10768 => 'War & Politics',
        ];

        $results = collect($credits['cast'] ?? [])
            ->filter(fn (array $item): bool => ($item['media_type'] === 'movie' && ! $existingMovieIds->has($item['id']))
                || ($item['media_type'] === 'tv' && ! $existingTvIds->has($item['id']))
            )
            ->filter(fn (array $item): bool => empty(
                array_intersect($item['genre_ids'] ?? [], $excludedGenres)
            ))
            ->filter(fn (array $item): bool => ($item['vote_count'] ?? 0) >= 20)
            ->sortByDesc('popularity')
            ->take(40)
            ->map(function (array $item) use ($imageBase, $genreNames): array {
                $title = $item['media_type'] === 'movie' ? ($item['title'] ?? '') : ($item['name'] ?? '');
                $originalTitle = $item['media_type'] === 'movie'
                    ? ($item['original_title'] ?? null)
                    : ($item['original_name'] ?? null);

                return [
                    'tmdb_id' => $item['id'],
                    'media_type' => $item['media_type'],
                    'title' => $title,
                    'original_title' => $originalTitle !== $title ? $originalTitle : null,
                    'year' => $this->extractYear($item),
                    'rating' => isset($item['vote_average']) ? round((float) $item['vote_average'], 1) : null,
                    'overview' => ($item['overview'] ?? '') !== '' ? $item['overview'] : null,
                    'genres' => array_values(array_filter(
                        array_map(fn (int $id): ?string => $genreNames[$id] ?? null, $item['genre_ids'] ?? [])
                    )),
                    'poster_url' => $item['poster_path'] ? $imageBase.$item['poster_path'] : null,
                    'character' => $item['character'] ?? null,
                    'add_url' => $item['media_type'] === 'movie'
                        ? route('movies.store')
                        : route('tv.store'),
                    'tmdb_url' => 'https://www.themoviedb.org/'.$item['media_type'].'/'.$item['id'],
                ];
            })
            ->values();

        return response()->json($results);
    }

    private function extractYear(array $item): ?string
    {
        $date = $item['media_type'] === 'movie'
            ? ($item['release_date'] ?? null)
            : ($item['first_air_date'] ?? null);

        return $date ? substr($date, 0, 4) : null;
    }
}
