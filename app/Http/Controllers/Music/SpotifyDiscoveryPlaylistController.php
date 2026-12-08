<?php

declare(strict_types=1);

namespace App\Http\Controllers\Music;

use App\Actions\Music\GenerateDiscoveryPlaylist;
use App\Http\Controllers\Controller;
use App\Http\Requests\Music\GenerateDiscoveryPlaylistRequest;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

final class SpotifyDiscoveryPlaylistController extends Controller
{
    public function __construct(
        private readonly GenerateDiscoveryPlaylist $action,
    ) {}

    public function store(GenerateDiscoveryPlaylistRequest $request): RedirectResponse
    {
        try {
            $result = $this->action->handle(
                playlistName: $request->validated('playlist_name'),
                trackLimit: (int) $request->validated('track_limit'),
            );

            return redirect()
                ->route('music.index')
                ->with('success', "Discovery playlist \"{$result['name']}\" created with {$result['track_count']} tracks.")
                ->with('playlist_url', $result['url']);
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }
}
