<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class SpotifyPlaylist extends Model
{
    protected $fillable = [
        'spotify_playlist_id',
        'playlist_type',
        'name',
        'period_type',
        'period_from',
        'period_to',
        'track_count',
        'url',
        'seed_info',
        'raw_tracks',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'seed_info' => 'array',
            'raw_tracks' => 'array',
        ];
    }

    public function isDiscovery(): bool
    {
        return $this->playlist_type === 'discovery';
    }

    /** @return BelongsToMany<Track, $this> */
    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'spotify_playlist_tracks')
            ->withPivot('play_count', 'position')
            ->orderBy('spotify_playlist_tracks.position');
    }
}
