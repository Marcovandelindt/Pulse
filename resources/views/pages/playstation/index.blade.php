<x-layouts.app title="PlayStation">

<div x-data="{ ...playstationIndex({ sleepItems: @js($sleepItems), galleryItems: @js($galleryItems), audioTracks: @js($audioTracks) }), syncOpen: false }" @keydown.escape.window="syncOpen = false">

    <x-layout.page-header title="PlayStation">
        <x-slot:actions>
            <button @click="syncOpen = true" class="btn btn--secondary btn--sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Sync sessions
            </button>
            <button @click="pickRandom()" class="btn btn--secondary btn--sm" x-show="sleepItems.length > 0" style="display:none;">🎲 Tonight?</button>
            <button @click="enterSleep()" class="btn btn--secondary btn--sm" x-show="sleepItems.length > 0" style="display:none;">☾ Sleep</button>
            <a href="{{ route('playstation.wishlist.index') }}" class="btn btn--secondary btn--sm">Wishlist</a>
            <a href="{{ route('playstation.play-next') }}" class="btn btn--secondary btn--sm">Play Next</a>
            <a href="{{ route('playstation.stats') }}" class="btn btn--secondary btn--sm">Stats</a>
            <a href="{{ route('playstation.sessions.index') }}" class="btn btn--secondary btn--sm">Sessions</a>
            <a href="{{ route('playstation.categories.index') }}" class="btn btn--secondary btn--sm">Categories</a>
            <a href="{{ route('playstation.sleep-music.index') }}" class="btn btn--secondary btn--sm">♪ Sleep Music</a>
            <a href="{{ route('playstation.create') }}" class="btn btn--secondary btn--sm">+ Add game</a>
        </x-slot:actions>
    </x-layout.page-header>

    @if(session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium"
             style="background: rgba(34,197,94,0.15); color: #4ade80; border: 1px solid rgba(34,197,94,0.25);">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 px-4 py-3 rounded-lg text-sm font-medium"
             style="background: rgba(239,68,68,0.15); color: #f87171; border: 1px solid rgba(239,68,68,0.25);">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 mb-6">
        <x-stats.stat-card
            label="Total Hours"
            :value="number_format($totalHours, 1) . 'h'"
            icon="clock"
        />
        <x-stats.stat-card
            label="Games"
            :value="$totalGames"
            icon="play"
        />
        <x-stats.stat-card
            label="Sessions"
            :value="number_format($totalSessions)"
            icon="play"
        />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 mb-6">

        <div class="lg:col-span-2" x-data="{ view: localStorage.getItem('ps_view') ?? 'grid' }" x-init="$watch('view', v => localStorage.setItem('ps_view', v))">

            @php $completedParam = $completed ? '1' : null; @endphp
            <div class="media-toolbar mb-4">
                <div class="flex gap-2 flex-wrap items-center">
                    <form method="GET" action="{{ route('playstation.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <input type="hidden" name="platform" value="{{ $platform }}">
                        <input type="hidden" name="completed" value="{{ $completed ? '1' : '' }}">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search games…"
                            class="form-input"
                            style="max-width: 200px;"
                        >
                        @if($search)
                            <a href="{{ route('playstation.index', array_filter(['sort' => $sort, 'platform' => $platform ?: null, 'completed' => $completedParam])) }}"
                               class="btn btn--secondary btn--sm">Clear</a>
                        @endif
                    </form>
                    @foreach(['', 'PS5', 'PS4', 'PS3', 'PSVITA'] as $p)
                        <a
                            href="{{ route('playstation.index', array_filter(['platform' => $p ?: null, 'sort' => $sort, 'search' => $search ?: null, 'completed' => $completedParam])) }}"
                            class="btn btn--sm {{ ($platform === $p || ($p === '' && ! $platform)) ? 'btn--primary' : 'btn--secondary' }}"
                        >{{ $p ?: 'All' }}</a>
                    @endforeach
                    <a
                        href="{{ route('playstation.index', array_filter(['sort' => $sort, 'platform' => $platform ?: null, 'search' => $search ?: null, 'completed' => $completed ? null : '1'])) }}"
                        class="btn btn--sm {{ $completed ? 'btn--primary' : 'btn--secondary' }}"
                    >✓ Completed</a>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm" style="color: var(--color-text-muted)">Sort:</span>
                    @foreach(['hours' => 'Most Played', 'name' => 'Name', 'last_played' => 'Last Played', 'completion' => 'Completion', 'roi' => 'ROI'] as $key => $label)
                        <a
                            href="{{ route('playstation.index', array_filter(['sort' => $key, 'platform' => $platform ?: null, 'search' => $search ?: null, 'completed' => $completedParam])) }}"
                            class="btn btn--sm {{ $sort === $key ? 'btn--primary' : 'btn--secondary' }}"
                        >{{ $label }}</a>
                    @endforeach
                    <div style="width:1px; height:1rem; background:var(--color-border);"></div>
                    <button @click="view = 'grid'" :class="view === 'grid' ? 'btn--primary' : 'btn--secondary'" class="btn btn--sm btn--icon" title="Grid view">
                        <svg width="13" height="13" viewBox="0 0 13 13" fill="currentColor">
                            <rect x="0" y="0" width="5.5" height="5.5" rx="1"/><rect x="7.5" y="0" width="5.5" height="5.5" rx="1"/>
                            <rect x="0" y="7.5" width="5.5" height="5.5" rx="1"/><rect x="7.5" y="7.5" width="5.5" height="5.5" rx="1"/>
                        </svg>
                    </button>
                    <button @click="view = 'list'" :class="view === 'list' ? 'btn--primary' : 'btn--secondary'" class="btn btn--sm btn--icon" title="List view">
                        <svg width="13" height="13" viewBox="0 0 13 13" fill="currentColor">
                            <rect x="0" y="1" width="13" height="2" rx="1"/><rect x="0" y="5.5" width="13" height="2" rx="1"/>
                            <rect x="0" y="10" width="13" height="2" rx="1"/>
                        </svg>
                    </button>
                </div>
            </div>

            @if($games->isEmpty())
                <x-ui.empty-state title="No games yet" description="Add your first game or sync from PS-Timetracker.">
                    <x-slot:action>
                        <a href="{{ route('playstation.create') }}" class="btn btn--primary btn--sm">+ Add Game</a>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                {{-- Grid view --}}
                <div class="gaming-grid" x-show="view === 'grid'">
                    @foreach($games as $game)
                        @php
                            $fallbacks = ['ps1.jpg','ps2.webp','ps3.jpg','ps4.jpg','ps5.jpg'];
                            $coverUrl  = $game->image_url ?? '/images/playstation/' . $fallbacks[$game->id % 5];
                        @endphp
                        <div class="gaming-card" x-data="{ isFavorite: {{ $game->is_favorite ? 'true' : 'false' }} }">
                            <div class="gaming-card__cover-wrap">
                                <a href="{{ route('playstation.show', $game) }}" class="gaming-card__cover-link">
                                    <img src="{{ $coverUrl }}" alt="{{ $game->label }}" class="gaming-card__cover">
                                </a>
                                @if($game->completion_percentage > 0)
                                    <span class="gaming-card__completion-badge">{{ number_format($game->completion_percentage, 0) }}%</span>
                                @endif
                                <button
                                    class="gaming-card__favorite"
                                    :class="{ 'gaming-card__favorite--active': isFavorite }"
                                    @click="
                                        isFavorite = !isFavorite;
                                        fetch('{{ route('playstation.favorite', $game) }}', {
                                            method: 'PATCH',
                                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                                        });
                                    "
                                    :title="isFavorite ? 'Remove from favorites' : 'Add to favorites'"
                                >★</button>
                            </div>
                            <div class="gaming-card__body">
                                <a href="{{ route('playstation.show', $game) }}" class="gaming-card__title">{{ $game->label }}</a>
                                <div class="gaming-card__meta">
                                    <span class="gaming-platform-badge" style="background: {{ $game->platformColor() }}">{{ $game->platform }}</span>
                                    @if($game->backlog_status)
                                        <x-ui.badge :color="$game->backlog_status->color()">{{ $game->backlog_status->label() }}</x-ui.badge>
                                    @endif
                                </div>
                                <div class="gaming-card__stats">
                                    <span>{{ number_format($game->calculated_hours, 1) }}h</span>
                                    @if($game->trophy_list_count > 0)
                                        <span>·</span>
                                        <span>🏆 {{ $game->earned_trophy_count }}/{{ $game->trophy_list_count }}</span>
                                    @endif
                                </div>
                                @if($game->latest_session_started_at)
                                    @php $lastSession = \Carbon\Carbon::parse($game->latest_session_started_at); @endphp
                                    <div class="gaming-card__last-played">{{ $lastSession->format('D d M') }} · {{ $lastSession->format('H:i') }}</div>
                                @elseif($game->last_played_at)
                                    <div class="gaming-card__last-played">{{ $game->last_played_at->format('D d M Y') }}</div>
                                @endif
                                @if($game->completion_percentage > 0)
                                    <div class="gaming-card__progress">
                                        <div class="gaming-card__progress-bar" style="width: {{ min(100, $game->completion_percentage) }}%"></div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- List view --}}
                <div class="gaming-list" x-show="view === 'list'" style="display:none;">
                    @foreach($games as $game)
                        @php
                            $fallbacks = ['ps1.jpg','ps2.webp','ps3.jpg','ps4.jpg','ps5.jpg'];
                            $coverUrl  = $game->image_url ?? '/images/playstation/' . $fallbacks[$game->id % 5];
                        @endphp
                        <div class="gaming-list-item">
                            <a href="{{ route('playstation.show', $game) }}" class="gaming-list-item__cover-link">
                                <img src="{{ $coverUrl }}" alt="{{ $game->label }}" class="gaming-list-item__cover">
                            </a>
                            <div class="gaming-list-item__info">
                                <a href="{{ route('playstation.show', $game) }}" class="gaming-list-item__title">{{ $game->label }}</a>
                                <div class="gaming-list-item__badges">
                                    <span class="gaming-platform-badge" style="background: {{ $game->platformColor() }}">{{ $game->platform }}</span>
                                    @if($game->backlog_status)
                                        <x-ui.badge :color="$game->backlog_status->color()">{{ $game->backlog_status->label() }}</x-ui.badge>
                                    @endif
                                </div>
                                <div class="gaming-list-item__stats">
                                    {{ number_format($game->calculated_hours, 1) }}h
                                    @if($game->trophy_list_count > 0)
                                        · 🏆 {{ $game->earned_trophy_count }}/{{ $game->trophy_list_count }}
                                    @endif
                                    @if($game->price_per_hour !== null)
                                        · €{{ number_format($game->price_per_hour, 2) }}/hr
                                    @endif
                                </div>
                            </div>
                            @if($game->completion_percentage > 0)
                                <div class="gaming-list-item__completion">
                                    {{ number_format($game->completion_percentage, 0) }}%
                                </div>
                            @endif
                            <div class="gaming-list-item__right">
                                @if($game->latest_session_started_at)
                                    @php
                                        $sessionStart = \Carbon\Carbon::parse($game->latest_session_started_at);
                                        $sessionEnd   = $game->latest_session_ended_at
                                            ? \Carbon\Carbon::parse($game->latest_session_ended_at)
                                            : null;
                                    @endphp
                                    <span class="gaming-list-item__date">{{ $sessionStart->format('d M Y') }}</span>
                                    <span class="gaming-list-item__time">
                                        {{ $sessionStart->format('H:i') }}{{ $sessionEnd ? ' – ' . $sessionEnd->format('H:i') : '' }}
                                    </span>
                                @elseif($game->last_played_at)
                                    <span class="gaming-list-item__date">{{ $game->last_played_at->format('d M Y') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($games->hasPages())
                <div class="mt-6">
                    {{ $games->links() }}
                </div>
            @endif

        </div>

        <div>
            @if($currentGame)
                <x-ui.card title="Now gaming" class="card--flush mb-6">
                    <x-playstation.now-gaming :game="$currentGame" />
                </x-ui.card>
            @endif

            @if($recentSessions->isNotEmpty())
                <x-ui.card title="Recent Sessions">
                    <div class="gaming-session-list">
                        @foreach($recentSessions as $session)
                            <div class="gaming-session-item">
                                <div class="gaming-session-item__game">
                                    <a href="{{ route('playstation.show', $session->game) }}" class="gaming-session-item__title">
                                        {{ $session->game->label }}
                                    </a>
                                    <span class="gaming-platform-badge" style="background: {{ $session->game->platformColor() }}">
                                        {{ $session->game->platform }}
                                    </span>
                                </div>
                                <div class="gaming-session-item__meta">
                                    <span class="gaming-session-item__duration">{{ $session->formatted_duration }}</span>
                                    <span class="gaming-session-item__date">{{ $session->started_at->format('d M, H:i') }} – {{ $session->end_time->format('H:i') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @else
                <x-ui.card title="Recent Sessions">
                    <p class="text-sm" style="color: var(--color-text-muted)">
                        No sessions yet. Run <code>playstation:sync-sessions</code> to import.
                    </p>
                </x-ui.card>
            @endif
        </div>

    </div>

    {{-- Sleep mode --}}
    <div class="sleep-mode" x-show="sleepOpen" :class="{ 'sleep-mode--gallery': sleepMode === 'gallery' }" style="display:none;">
        <div class="sleep-mode__backdrop"
             :style="sleepItem ? `background-image: url('${sleepItem.image_url}')` : ''">
        </div>

        <div class="sleep-mode__fade" :class="{ 'sleep-mode__fade--active': sleepTransitioning }"></div>

        <button class="sleep-mode__close" @click="exitSleep()">✕</button>

        <div class="sleep-mode__modes">
            <button class="sleep-mode__mode-btn" :class="{ 'sleep-mode__mode-btn--active': sleepMode === 'standard' }" @click="setMode('standard')">All</button>
            <button class="sleep-mode__mode-btn" :class="{ 'sleep-mode__mode-btn--active': sleepMode === 'covers' }" @click="setMode('covers')" x-show="coversItems.length > 0" style="display:none;">Covers</button>
            <button class="sleep-mode__mode-btn" :class="{ 'sleep-mode__mode-btn--active': sleepMode === 'gallery' }" @click="setMode('gallery')" x-show="galleryItems.length > 0" style="display:none;">Gallery</button>
        </div>

        <button class="sleep-mode__nav sleep-mode__nav--prev" @click="_sleepPrev()">‹</button>
        <button class="sleep-mode__nav sleep-mode__nav--next" @click="_sleepNext()">›</button>

        {{-- Standard mode --}}
        <div class="sleep-mode__clock" x-show="sleepMode === 'standard' || sleepMode === 'covers'">
            <div class="sleep-mode__clock-time" x-text="clockTime"></div>
            <div class="sleep-mode__clock-date" x-text="clockDate"></div>
        </div>

        <div class="sleep-mode__content" x-show="sleepMode === 'standard' || sleepMode === 'covers'">
            <div class="sleep-mode__poster-wrap">
                <img :src="sleepItem?.image_url" :alt="sleepItem?.title" class="sleep-mode__poster">
            </div>
            <div class="sleep-mode__info">
                <div class="sleep-mode__title" x-text="sleepItem?.title"></div>
                <div class="sleep-mode__meta" x-text="sleepItem?.platform"></div>
                <div class="sleep-mode__stats">
                    <div>
                        <div class="sleep-mode__stat-label">Hours played</div>
                        <div class="sleep-mode__stat" x-text="sleepItem?.hours + 'h'"></div>
                    </div>
                    <div x-show="sleepItem?.completion > 0">
                        <div class="sleep-mode__stat-label">Completion</div>
                        <div class="sleep-mode__stat" x-text="sleepItem?.completion + '%'"></div>
                        <div class="sleep-mode__bar-wrap">
                            <div class="sleep-mode__bar" :style="`width: ${sleepItem?.completion ?? 0}%`"></div>
                        </div>
                    </div>
                    <div x-show="sleepItem?.last_played">
                        <div class="sleep-mode__stat-label">Last played</div>
                        <div class="sleep-mode__stat" x-text="sleepItem?.last_played"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Gallery mode --}}
        <div class="sleep-mode__gallery-image-wrap" x-show="sleepMode === 'gallery'" style="display:none;">
            <img :src="sleepItem?.image_url" :alt="sleepItem?.game_title" class="sleep-mode__gallery-image">
        </div>

        <div class="sleep-mode__gallery-info" x-show="sleepMode === 'gallery'" style="display:none;">
            <div class="sleep-mode__gallery-clock">
                <span x-text="clockTime"></span>
                <span class="sleep-mode__gallery-clock-date" x-text="clockDate"></span>
            </div>
            <div class="sleep-mode__gallery-caption-wrap">
                <div class="sleep-mode__gallery-game" x-text="sleepItem?.game_title"></div>
                <div class="sleep-mode__gallery-caption" x-show="sleepItem?.caption" x-text="sleepItem?.caption"></div>
            </div>
        </div>

        {{-- Audio controls --}}
        <div class="sleep-mode__audio" x-show="audioTracks.length > 0" style="display:none;">
            <button class="sleep-mode__audio-btn" x-show="audioTracks.length > 1" style="display:none;" @click="audioPrev()">&#9664;</button>
            <button class="sleep-mode__audio-btn sleep-mode__audio-btn--play" @click="audioToggle()">
                <span x-show="!audioPlaying">&#9654;</span>
                <span x-show="audioPlaying" style="display:none;">&#9646;&#9646;</span>
            </button>
            <button class="sleep-mode__audio-btn" x-show="audioTracks.length > 1" style="display:none;" @click="audioNext()">&#9654;</button>
            <div class="sleep-mode__audio-track">
                <span x-text="audioTrack?.title ?? ''"></span>
                <span x-show="audioTrack?.game_name" style="display:none; opacity:.55;" x-text="audioTrack?.game_name ? ' · ' + audioTrack.game_name : ''"></span>
            </div>
            <input
                type="range"
                min="0" max="1" step="0.05"
                :value="audioVolume"
                @input="audioSetVolume(parseFloat($event.target.value))"
                class="sleep-mode__audio-volume"
                title="Volume"
            >
        </div>

        <div class="sleep-mode__counter" x-text="`${sleepIndex + 1} / ${currentSleepItems.length}`"></div>

        <div class="sleep-progress">
            <div
                class="sleep-progress__fill"
                x-effect="sleepIndex; $el.style.animation = 'none'; $el.offsetWidth; $el.style.animation = ''"
            ></div>
        </div>
    </div>

    {{-- Tonight? modal --}}
    <div
        x-show="pickOpen"
        x-transition.opacity
        @keydown.escape.window="closePick()"
        class="modal"
        style="display:none;"
    >
        <div class="modal__backdrop" @click="closePick()"></div>
        <div class="modal__panel" style="max-width: 360px; padding: 0; overflow: hidden;" @click.stop>
            <template x-if="pickedGame">
                <div>
                    <div style="position: relative;">
                        <img :src="pickedGame.image_url" :alt="pickedGame.title" style="width: 100%; height: 200px; object-fit: cover; display: block;">
                        <div style="position: absolute; inset: 0; background: linear-gradient(to top, rgba(15,17,23,0.95) 0%, transparent 60%);"></div>
                        <div style="position: absolute; bottom: 0.75rem; left: 1rem; right: 1rem;">
                            <div class="text-xs font-medium mb-1" style="color: var(--color-text-muted);">Tonight you're playing</div>
                            <div class="text-lg font-bold leading-tight" style="color: var(--color-text-primary);" x-text="pickedGame.title"></div>
                        </div>
                    </div>
                    <div style="padding: 1rem 1rem 1.25rem;">
                        <div class="flex items-center gap-3 mb-4 text-sm" style="color: var(--color-text-muted);">
                            <span x-text="pickedGame.platform"></span>
                            <span>·</span>
                            <span x-text="pickedGame.hours + 'h played'"></span>
                            <template x-if="pickedGame.completion > 0">
                                <span>· <span x-text="pickedGame.completion + '% done'"></span></span>
                            </template>
                        </div>
                        <div class="flex gap-2">
                            <a :href="pickedGame.url" class="btn btn--primary btn--sm flex-1 justify-center">Let's go →</a>
                            <button @click="pickRandom()" class="btn btn--secondary btn--sm">🎲 Re-roll</button>
                            <button @click="closePick()" class="btn btn--secondary btn--sm">✕</button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- PlayStation session sync modal --}}
    <div x-show="syncOpen" x-cloak class="psn-sync-modal" @click.self="syncOpen = false">
        <div class="psn-sync-modal__panel">
            <div class="psn-sync-modal__header">
                <span>Sync PlayStation Sessions</span>
                <button class="psn-sync-modal__close" @click="syncOpen = false">✕</button>
            </div>

            <form method="POST" action="{{ route('playstation.sessions.sync') }}" class="psn-sync-modal__body">
                @csrf
                <p class="psn-sync-modal__desc">
                    Pulls recent sessions from ps-timetracker.com. If your profile is private, paste your session cookie below.
                </p>

                <label class="psn-sync-modal__label" for="sync-cookie">
                    Session cookie
                    <span class="psn-sync-modal__optional">optional</span>
                </label>
                <textarea
                    id="sync-cookie"
                    name="cookie"
                    class="psn-sync-modal__textarea"
                    rows="3"
                    placeholder="_my_app_session=..."
                    spellcheck="false"
                ></textarea>
                <p class="psn-sync-modal__hint">
                    Find it in DevTools → Application → Cookies → ps-timetracker.com → <code>_my_app_session</code>
                </p>

                <div class="psn-sync-modal__footer">
                    <button type="button" class="btn btn--secondary btn--sm" @click="syncOpen = false">Cancel</button>
                    <button type="submit" class="btn btn--primary btn--sm">Sync now</button>
                </div>
            </form>
        </div>
    </div>

</div>

</x-layouts.app>
