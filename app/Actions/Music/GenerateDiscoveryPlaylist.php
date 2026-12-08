<?php

declare(strict_types=1);

namespace App\Actions\Music;

use App\Models\Artist;
use App\Models\Setting;
use App\Models\SpotifyPlaylist;
use App\Models\Track;
use App\Services\Spotify\SpotifyPlaylistService;
use App\Services\Spotify\SpotifyService;
use RuntimeException;

final class GenerateDiscoveryPlaylist
{
    private const int MIN_ARTIST_POPULARITY = 40;

    public function __construct(
        private readonly SpotifyService $spotify,
        private readonly SpotifyPlaylistService $playlistService,
    ) {}

    /** @return array<string, mixed> */
    public function handle(string $playlistName, int $trackLimit): array
    {
        $seeds = $this->resolveTopArtists();

        if (empty($seeds)) {
            throw new RuntimeException('Not enough listening history to generate recommendations. Sync some plays first.');
        }

        $tracks = $this->discover($seeds, $trackLimit);

        if (empty($tracks)) {
            throw new RuntimeException('Could not find any unheard tracks. Try again later.');
        }

        $userId = Setting::get('spotify_id');
        if (! $userId) {
            throw new RuntimeException('Spotify user ID not found. Please reconnect Spotify.');
        }

        $description = 'Discovered via Pulse — based on your top artists. Generated '.now()->format('M j, Y').'.';

        $playlistId = $this->playlistService->create($userId, $playlistName, $description);
        $this->playlistService->addTracks($playlistId, array_column($tracks, 'uri'));

        $url = $this->playlistService->getUrl($playlistId);

        SpotifyPlaylist::create([
            'spotify_playlist_id' => $playlistId,
            'playlist_type' => 'discovery',
            'name' => $playlistName,
            'period_type' => 'discovery',
            'track_count' => count($tracks),
            'url' => $url,
            'seed_info' => ['artists' => $seeds, 'tracks' => []],
            'raw_tracks' => $tracks,
        ]);

        return [
            'url' => $url,
            'name' => $playlistName,
            'track_count' => count($tracks),
        ];
    }

    /** @return array<int, array{id: string, name: string}> */
    private function resolveTopArtists(): array
    {
        foreach ([3, 6] as $months) {
            $rows = Artist::select('artists.id', 'artists.spotify_artist_id', 'artists.name', 'artists.genres')
                ->join('track_artists', 'track_artists.artist_id', '=', 'artists.id')
                ->join('tracks', 'tracks.id', '=', 'track_artists.track_id')
                ->join('plays', 'plays.track_id', '=', 'tracks.id')
                ->where('track_artists.is_primary', true)
                ->where('plays.played_at', '>=', now()->subMonths($months))
                ->whereNotNull('artists.spotify_artist_id')
                ->groupBy('artists.id', 'artists.spotify_artist_id', 'artists.name', 'artists.genres')
                ->orderByRaw('COUNT(*) DESC')
                ->limit(5)
                ->get();

            if ($rows->isNotEmpty()) {
                return $rows
                    ->filter(fn (Artist $a) => is_string($a->spotify_artist_id) && $a->spotify_artist_id !== '')
                    ->map(fn (Artist $a) => ['id' => (string) $a->spotify_artist_id, 'name' => $a->name])
                    ->values()
                    ->all();
            }
        }

        return [];
    }

    /**
     * @param  array<int, array{id: string, name: string}>  $seedArtists
     * @return array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}>
     */
    private function discover(array $seedArtists, int $limit): array
    {
        $genres = $this->resolveGenres(array_column($seedArtists, 'id'));

        if (! empty($genres)) {
            $tracks = $this->discoverByPopularArtistsInGenre($genres, $seedArtists, $limit);
            if (! empty($tracks)) {
                return $tracks;
            }
        }

        return $this->discoverByArtistAlbums($seedArtists, $limit);
    }

    /**
     * @param  string[]  $spotifyArtistIds
     * @return string[]
     */
    private function resolveGenres(array $spotifyArtistIds): array
    {
        $artists = Artist::whereIn('spotify_artist_id', $spotifyArtistIds)->get();

        if (! $artists->contains(fn (Artist $a) => ! empty($a->genres))) {
            foreach ($artists as $artist) {
                if (! is_string($artist->spotify_artist_id) || $artist->spotify_artist_id === '') {
                    continue;
                }

                $data = $this->spotify->get("/artists/{$artist->spotify_artist_id}");
                $fetched = isset($data['genres']) && is_array($data['genres']) ? $data['genres'] : [];

                if (! empty($fetched)) {
                    $artist->update(['genres' => $fetched]);
                    $artist->genres = $fetched;
                }
            }
        }

        /** @var array<string, int> $tally */
        $tally = [];
        foreach ($artists as $artist) {
            foreach ($artist->genres ?? [] as $genre) {
                if ($genre !== '') {
                    $tally[$genre] = ($tally[$genre] ?? 0) + 1;
                }
            }
        }

        arsort($tally);

        return array_keys($tally);
    }

    /**
     * Search Spotify for ARTISTS in the top 2 genres, filter by popularity,
     * then pull their top tracks. This avoids obscure/niche results.
     *
     * @param  string[]  $genres
     * @param  array<int, array{id: string, name: string}>  $seedArtists
     * @return array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}>
     */
    private function discoverByPopularArtistsInGenre(array $genres, array $seedArtists, int $limit): array
    {
        $seedIndex = array_flip(array_column($seedArtists, 'id'));

        /** @var array<string, true> $candidateIds */
        $candidateIds = [];

        foreach (array_slice($genres, 0, 2) as $genre) {
            $response = $this->spotify->get('/search', [
                'q' => "genre:{$genre}",
                'type' => 'artist',
                'limit' => 50,
                'market' => 'from_token',
            ]);

            $items = $response['artists']['items'] ?? [];
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $artist) {
                if (! is_array($artist) || ! isset($artist['id'])) {
                    continue;
                }

                $popularity = is_int($artist['popularity'] ?? null) ? $artist['popularity'] : 0;

                if ($popularity < self::MIN_ARTIST_POPULARITY) {
                    continue;
                }

                if (isset($seedIndex[$artist['id']])) {
                    continue;
                }

                $candidateIds[$artist['id']] = true;
            }
        }

        if (empty($candidateIds)) {
            return [];
        }

        $pool = array_keys($candidateIds);
        shuffle($pool);

        return $this->topTracksFromArtistPool($pool, $limit);
    }

    /**
     * @param  string[]  $artistIds
     * @return array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}>
     */
    private function topTracksFromArtistPool(array $artistIds, int $limit): array
    {
        $knownIds = Track::pluck('spotify_track_id')->flip();

        /** @var array<string, true> $addedIds */
        $addedIds = [];

        /** @var array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}> $discovered */
        $discovered = [];

        foreach (array_slice($artistIds, 0, 25) as $artistId) {
            if (count($discovered) >= $limit) {
                break;
            }

            $response = $this->spotify->get("/artists/{$artistId}/top-tracks", ['market' => 'from_token']);
            $tracks = $response['tracks'] ?? [];
            if (! is_array($tracks)) {
                continue;
            }

            foreach ($tracks as $t) {
                if (! is_array($t) || ! isset($t['id'])) {
                    continue;
                }

                if ($knownIds->has($t['id']) || isset($addedIds[$t['id']])) {
                    continue;
                }

                if (count($discovered) >= $limit) {
                    break;
                }

                $artistNames = implode(', ', array_column(is_array($t['artists'] ?? null) ? $t['artists'] : [], 'name'));
                $albumImages = is_array($t['album']['images'] ?? null) ? $t['album']['images'] : [];

                $discovered[] = [
                    'id' => (string) $t['id'],
                    'name' => (string) ($t['name'] ?? ''),
                    'uri' => (string) ($t['uri'] ?? ''),
                    'artists' => $artistNames,
                    'album' => (string) ($t['album']['name'] ?? ''),
                    'album_image' => (string) ($albumImages[0]['url'] ?? ''),
                ];
                $addedIds[$t['id']] = true;
            }
        }

        return $discovered;
    }

    /**
     * Fallback: unheard tracks from seed artists' own albums, spread evenly.
     *
     * @param  array<int, array{id: string, name: string}>  $seedArtists
     * @return array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}>
     */
    private function discoverByArtistAlbums(array $seedArtists, int $limit): array
    {
        $knownIds = Track::pluck('spotify_track_id')->flip();
        $perArtistLimit = (int) ceil($limit / count($seedArtists));

        /** @var array<string, true> $addedIds */
        $addedIds = [];

        /** @var array<int, array{id: string, name: string, uri: string, artists: string, album: string, album_image: string}> $discovered */
        $discovered = [];

        foreach ($seedArtists as $seed) {
            $artistCount = 0;

            $albumsResponse = $this->spotify->get("/artists/{$seed['id']}/albums", [
                'include_groups' => 'album,single',
                'limit' => 5,
                'market' => 'from_token',
            ]);

            $albums = $albumsResponse['items'] ?? [];
            if (! is_array($albums)) {
                continue;
            }

            foreach ($albums as $album) {
                if ($artistCount >= $perArtistLimit) {
                    break;
                }

                $albumId = $album['id'] ?? null;
                if (! is_string($albumId)) {
                    continue;
                }

                $tracksResponse = $this->spotify->get("/albums/{$albumId}/tracks", ['limit' => 10]);
                $tracks = $tracksResponse['items'] ?? [];
                if (! is_array($tracks)) {
                    continue;
                }

                foreach ($tracks as $t) {
                    if ($artistCount >= $perArtistLimit) {
                        break;
                    }

                    if (! is_array($t) || ! isset($t['id'])) {
                        continue;
                    }

                    if ($knownIds->has($t['id']) || isset($addedIds[$t['id']])) {
                        continue;
                    }

                    $artistNames = implode(', ', array_column(is_array($t['artists'] ?? null) ? $t['artists'] : [], 'name'));
                    $albumImages = is_array($album['images'] ?? null) ? $album['images'] : [];

                    $discovered[] = [
                        'id' => (string) $t['id'],
                        'name' => (string) ($t['name'] ?? ''),
                        'uri' => (string) ($t['uri'] ?? ''),
                        'artists' => $artistNames,
                        'album' => (string) ($album['name'] ?? ''),
                        'album_image' => (string) ($albumImages[0]['url'] ?? ''),
                    ];
                    $addedIds[$t['id']] = true;
                    $artistCount++;
                }
            }
        }

        return $discovered;
    }
}
