<x-layouts.app title="{{ $series->name }}">

@php
$episodeStates   = [];
$seasonEpisodeIds = [];
foreach ($series->seasons as $season) {
    $ids = [];
    foreach ($season->episodes as $ep) {
        $episodeStates[$ep->id] = $ep->watches->map(fn ($w) => [
            'id'   => $w->id,
            'date' => $w->formattedWatchedAt(),
        ])->values()->toArray();
        $ids[] = $ep->id;
    }
    $seasonEpisodeIds[$season->id] = $ids;
}
@endphp

<div
    x-data="tvShow({
        episodeWatches:   @js($episodeStates),
        seasonEpisodeIds: @js($seasonEpisodeIds),
        seriesId:   {{ $series->id }},
        seriesName: '{{ addslashes($series->name_en ?? $series->name) }}',
        userRating: {{ $series->user_rating ?? 'null' }},
        isFavorite: {{ $series->is_favorite ? 'true' : 'false' }},
        routes: {
            bulk:     '{{ route('tv.watches.bulk', $series) }}',
            refresh:  '{{ route('tv.refresh', $series) }}',
            destroy:  '{{ route('tv.destroy', $series) }}',
            index:    '{{ route('tv.index') }}',
            rating:   '{{ route('tv.rating', $series) }}',
            favorite: '{{ route('tv.favorite', $series) }}',
        },
    })"
    @keydown.escape.window="bulkOpen = false; watchOpen = false; seasonBulkOpen = false"
    @keydown.enter.window="if (watchOpen) addWatch(); else if (bulkOpen) bulkWatch(); else if (seasonBulkOpen) bulkWatchSeason()"
>

    {{-- Backdrop hero --}}
    @if ($series->backdrop_url)
        <div class="media-hero media-hero--centered" style="background-image: url('{{ $series->backdrop_url }}')">
            <div class="media-hero__overlay"></div>
        </div>
    @endif

    <div class="media-detail">

        {{-- Poster + info --}}
        <div class="media-detail__main">
            <div class="media-detail__poster-wrap">
                @if ($series->poster_url)
                    <img src="{{ $series->poster_url }}" alt="{{ $series->name }}" class="media-detail__poster">
                @endif
            </div>

            <div class="media-detail__info">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <h1 class="media-detail__title">{{ $series->name_en ?? $series->name }}</h1>
                        @if ($series->original_name && $series->original_name !== $series->name)
                            <div class="media-detail__original-title">{{ $series->original_name }}</div>
                        @endif
                        @if ($series->name_en && $series->name_en !== $series->name)
                            <div class="media-detail__original-title">{{ $series->name }}</div>
                        @endif
                    </div>
                    <div class="flex gap-2 flex-wrap justify-end shrink-0">
                        <button
                            type="button"
                            @click="toggleFavorite()"
                            class="btn btn--secondary btn--sm"
                            :class="{ 'btn--favorite-active': isFavorite }"
                            x-text="isFavorite ? '★ Favorited' : '☆ Favorite'"
                        ></button>
                        <button type="button" @click="bulkOpen = true" class="btn btn--primary btn--sm">Mark all watched</button>
                        <button type="button" @click="refreshSeries()" class="btn btn--secondary btn--sm" :disabled="refreshing">
                            <span x-show="!refreshing">Refresh</span>
                            <span x-show="refreshing">Refreshing…</span>
                        </button>
                        <form method="POST" action="{{ route('tv.backdrop', $series) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="backdrop" id="tv-backdrop-input" accept="image/*" class="hidden" onchange="this.form.submit()">
                            <button type="button" onclick="document.getElementById('tv-backdrop-input').click()" class="btn btn--secondary btn--sm">🖼 Backdrop</button>
                        </form>
                        <form method="POST" action="{{ route('tv.exclude-cast', $series) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn--sm {{ $series->exclude_cast ? 'btn--exclude-cast-active' : 'btn--secondary' }}">
                                {{ $series->exclude_cast ? '⊘ Geen acteurs' : 'Acteurs' }}
                            </button>
                        </form>
                        <a href="{{ route('tv.watches.index', $series) }}" class="btn btn--secondary btn--sm">Watch history</a>
                        <button type="button" @click="removeSeries()" class="btn btn--danger btn--sm">Remove</button>
                        <a href="{{ route('tv.index') }}" class="btn btn--secondary btn--sm">&larr; Back</a>
                    </div>
                </div>

                <div class="media-detail__meta-row">
                    @if ($series->first_air_date) <span>{{ $series->first_air_date->year }}</span> @endif
                    @if ($series->status) <span>{{ $series->status }}</span> @endif
                    @if ($series->original_language) <span>{{ strtoupper($series->original_language) }}</span> @endif
                    @if ($series->vote_average) <span>★ {{ $series->vote_average }}</span> @endif
                    @if ($series->number_of_seasons) <span>{{ $series->number_of_seasons }} seasons</span> @endif
                </div>

                @if ($series->genres)
                    <div class="media-detail__genres">
                        @foreach ($series->genres as $genre)
                            <span class="badge badge--muted">{{ $genre }}</span>
                        @endforeach
                    </div>
                @endif

                @if ($series->overview)
                    <p class="media-detail__overview">{{ $series->overview }}</p>
                @endif

                <div class="media-detail__stats-row">
                    <div class="media-detail__stat">
                        @if ($series->completion_percentage < 100)
                            <div class="media-detail__stat-value">{{ $series->episodes_watched }} / {{ $series->number_of_episodes }}</div>
                        @else
                            <div class="media-detail__stat-value">{{ $series->episodes_watched }}</div>
                        @endif
                        <div class="media-detail__stat-label">episodes watched</div>
                    </div>
                    <div class="media-detail__stat">
                        @php $watchedHours = $series->watched_runtime_minutes > 0 ? round($series->watched_runtime_minutes / 60, 1) : null; @endphp
                        <div class="media-detail__stat-value">{{ $watchedHours ? $watchedHours . 'h' : '—' }}</div>
                        <div class="media-detail__stat-label">time watched</div>
                    </div>
                    @if ($series->last_watched_at)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">{{ $series->last_watched_at->format('d M Y') }}</div>
                            <div class="media-detail__stat-label">last watched</div>
                        </div>
                    @endif
                    @if ($series->vote_average)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">★ {{ $series->vote_average }}</div>
                            <div class="media-detail__stat-label">TMDB rating</div>
                        </div>
                    @endif
                    @if ($series->completion_percentage < 100)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">{{ round($series->completion_percentage) }}%</div>
                            <div class="media-detail__stat-label">completion</div>
                        </div>
                    @else
                        <div class="media-detail__stat media-detail__stat--interactive" @click="ratingEditing = true">
                            <template x-if="!ratingEditing">
                                <div>
                                    <div class="media-detail__stat-value" x-text="userRating ? '★ ' + userRating : '—'"></div>
                                    <div class="media-detail__stat-label">your rating</div>
                                </div>
                            </template>
                            <template x-if="ratingEditing">
                                <div @click.stop>
                                    <input
                                        type="number"
                                        x-model="ratingInput"
                                        x-ref="ratingInput"
                                        x-effect="if (ratingEditing) $nextTick(() => $refs.ratingInput.focus())"
                                        @blur="saveRating()"
                                        @keydown.enter="saveRating()"
                                        @keydown.escape="ratingEditing = false; ratingInput = userRating ?? ''"
                                        class="form-input"
                                        min="1" max="10" step="0.1"
                                        placeholder="1–10"
                                        style="width:5rem; padding: 0.25rem 0.5rem; font-size:0.875rem;"
                                    >
                                    <div class="media-detail__stat-label">your rating</div>
                                </div>
                            </template>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Cast --}}
        @php
            $activeCast  = $series->people->filter(fn ($p) => ! $p->pivot->excluded)->values();
            $excludedCast = $series->people->filter(fn ($p) => $p->pivot->excluded)->values();
        @endphp
        @if ($series->people->isNotEmpty())
            <div x-data="{ castSearch: '', excludedOpen: false }">
                <x-ui.card title="Cast" class="mt-6">
                    <x-slot:action>
                        <input
                            type="search"
                            x-model="castSearch"
                            placeholder="Search actor or character…"
                            class="cast-search-input"
                        >
                    </x-slot:action>

                    <div class="media-cast media-cast--grid">
                        @foreach ($activeCast->take(40) as $person)
                            <div
                                class="media-cast__item"
                                data-name="{{ Str::lower(($person->name_en ?? $person->name) . ' ' . $person->name) }}"
                                data-character="{{ Str::lower($person->pivot->character ?? '') }}"
                                x-data="{ favorite: {{ $person->is_favorite ? 'true' : 'false' }} }"
                                x-show="castSearch
                                    ? $el.dataset.name.includes(castSearch.toLowerCase()) || $el.dataset.character.includes(castSearch.toLowerCase())
                                    : {{ $loop->index }} < 20 || showAllCast"
                            >
                                <a href="{{ route('actors.show', $person) }}" class="media-cast__member">
                                    <img
                                        src="{{ $person->profile_url ?? asset('cast-placeholder.svg') }}"
                                        alt="{{ $person->name }}"
                                        class="media-cast__photo"
                                    >
                                    <div class="media-cast__name">
                                        {{ $person->name }}
                                        @if($person->name_en)
                                            <span class="media-cast__name-romanized">({{ $person->name_en }})</span>
                                        @endif
                                    </div>
                                    @if ($person->pivot->character)
                                        <div class="media-cast__role">{{ $person->pivot->character }}</div>
                                    @endif
                                    @if ($person->pivot->episode_count)
                                        <div class="media-cast__episodes">{{ $person->pivot->episode_count }} ep</div>
                                    @endif
                                </a>
                                <button
                                    class="media-cast__favorite-btn"
                                    :class="favorite ? 'media-cast__favorite-btn--active' : ''"
                                    title="Toggle favorite"
                                    @click.prevent="
                                        fetch('{{ route('actors.favorite.toggle', $person) }}', {
                                            method: 'PATCH',
                                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                                        })
                                        .then(r => r.json())
                                        .then(data => { favorite = data.is_favorite })
                                    "
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" style="width:0.75rem;height:0.75rem;" :fill="favorite ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                                    </svg>
                                </button>
                                <form method="POST" action="{{ route('tv.cast.excluded.toggle', [$series, $person]) }}" class="media-cast__exclude-form">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="media-cast__exclude-btn" title="Exclude from cast">&times;</button>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    @if ($activeCast->count() > 20)
                        <button
                            x-show="!castSearch"
                            @click="showAllCast = !showAllCast"
                            class="btn btn--secondary btn--sm mt-4"
                            x-text="showAllCast ? 'Show less' : 'Show {{ min($activeCast->count(), 40) - 20 }} more'"
                        ></button>
                    @endif

                    @if ($excludedCast->isNotEmpty())
                        <div class="mt-4 pt-4" style="border-top: 1px solid var(--color-border);">
                            <button
                                type="button"
                                @click="excludedOpen = !excludedOpen"
                                class="media-cast__excluded-toggle"
                            >
                                <span x-text="excludedOpen ? '▼' : '▶'" class="text-xs"></span>
                                Excluded from cast ({{ $excludedCast->count() }})
                            </button>
                            <div x-show="excludedOpen" x-transition class="media-cast media-cast--grid mt-3" style="display:none;">
                                @foreach ($excludedCast as $person)
                                    <div class="media-cast__item">
                                        <a href="{{ route('actors.show', $person) }}" class="media-cast__member media-cast__member--excluded">
                                            <img
                                                src="{{ $person->profile_url ?? asset('cast-placeholder.svg') }}"
                                                alt="{{ $person->name }}"
                                                class="media-cast__photo"
                                            >
                                            <div class="media-cast__name">{{ $person->name_en ?? $person->name }}</div>
                                            @if($person->name_en)
                                                <div class="media-cast__native-name">{{ $person->name }}</div>
                                            @endif
                                            @if ($person->pivot->character)
                                                <div class="media-cast__role">{{ $person->pivot->character }}</div>
                                            @endif
                                        </a>
                                        <form method="POST" action="{{ route('tv.cast.excluded.toggle', [$series, $person]) }}" class="media-cast__exclude-form">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="media-cast__exclude-btn media-cast__exclude-btn--include" title="Re-include in cast">+</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-ui.card>
            </div>
        @endif

        {{-- Seasons accordion --}}
        @if ($series->seasons->isNotEmpty())
            <div class="mt-6">
                @foreach ($series->seasons as $season)
                    @if ($season->season_number === 0) @continue @endif
                    <div class="media-season">
                        <div class="media-season__header-wrap">
                            <button type="button"
                                    class="media-season__header"
                                    @click="toggleSeason({{ $season->id }})">
                                <svg x-bind:style="isSeasonOpen({{ $season->id }}) ? 'transform:rotate(90deg)' : ''"
                                     class="media-season__arrow"
                                     viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd"
                                          d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z"
                                          clip-rule="evenodd" />
                                </svg>
                                <span class="media-season__name">{{ $season->name }}</span>
                                @if ($season->air_date)
                                    <span class="media-season__meta">{{ $season->air_date->year }}</span>
                                @endif
                                <span class="media-season__progress"
                                      x-text="`${watchedInSeason({{ $season->id }})} / {{ $season->episodes->count() }} watched`">
                                </span>
                            </button>
                            <button type="button"
                                    class="btn btn--secondary btn--sm media-season__bulk-btn"
                                    @click.stop="openBulkWatchSeason({{ $season->id }}, '{{ addslashes($season->name) }}')">
                                Mark all watched
                            </button>
                            <button type="button"
                                    class="btn btn--secondary btn--sm media-season__bulk-btn"
                                    @click.stop="toggleSelectionMode()"
                                    x-show="isSeasonOpen({{ $season->id }})"
                                    style="display:none;"
                                    :class="selectionMode ? 'btn--active' : ''">
                                <span x-text="selectionMode ? 'Done' : 'Select'"></span>
                            </button>
                        </div>

                        <div class="media-season__body"
                             x-show="isSeasonOpen({{ $season->id }})"
                             x-transition
                             style="display:none;">
                            @if ($season->episodes->isEmpty())
                                <div class="media-season__empty">No episodes available.</div>
                            @else
                                <div class="media-episodes">
                                    @foreach ($season->episodes as $episode)
                                        <div class="media-episode"
                                             :class="{
                                                 'media-episode--watched':  !selectionMode && isWatched({{ $episode->id }}),
                                                 'media-episode--selected': selectionMode && isSelected({{ $episode->id }}),
                                             }"
                                             @click="selectionMode ? toggleEpisodeSelection({{ $episode->id }}) : openAddWatch({{ $episode->id }}, '{{ addslashes($episode->name) }}')">
                                            <div class="media-episode__select-check"
                                                 x-show="selectionMode"
                                                 style="display:none;"
                                                 :class="isSelected({{ $episode->id }}) ? 'media-episode__select-check--active' : ''">
                                            </div>
                                            <div class="media-episode__number">
                                                E{{ str_pad($episode->episode_number, 2, '0', STR_PAD_LEFT) }}
                                            </div>
                                            <div class="media-episode__info" style="flex:1">
                                                <div class="media-episode__name">{{ $episode->name }}</div>
                                                <div class="media-episode__meta">
                                                    @if ($episode->air_date)
                                                        <span>{{ $episode->air_date->format('d M Y') }}</span>
                                                    @endif
                                                    @if ($episode->runtime)
                                                        <span>{{ $episode->runtime }} min</span>
                                                    @endif
                                                </div>
                                                @if ($episode->overview)
                                                    <div class="media-episode__overview">{{ $episode->overview }}</div>
                                                @endif
                                                <div class="media-episode__pills" x-show="watchesForEpisode({{ $episode->id }}).length > 0" style="display:none;">
                                                    <template x-for="watch in watchesForEpisode({{ $episode->id }})" :key="watch.id">
                                                        <span class="ep-watch-badge">
                                                            <span class="ep-watch-badge__date" x-text="watch.date || '?'"></span>
                                                            <button
                                                                class="ep-watch-badge__delete"
                                                                @click.stop="deleteWatch(watch.id, {{ $episode->id }})"
                                                                title="Remove watch"
                                                            >&times;</button>
                                                        </span>
                                                    </template>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                class="btn btn--secondary btn--sm media-episode__up-to"
                                                @click.stop="openUpToWatch({{ $episode->id }}, '{{ addslashes($episode->name) }}')"
                                                title="Mark all episodes up to here as watched"
                                                x-show="!selectionMode"
                                                style="display:none;"
                                            >↑ Up to here</button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>

    {{-- Episode selection action bar --}}
    <div class="episode-select-bar"
         x-show="selectionMode && selectedEpisodes.length > 0"
         x-transition
         style="display:none;">
        <span class="episode-select-bar__count"
              x-text="`${selectedEpisodes.length} episode${selectedEpisodes.length !== 1 ? 's' : ''} selected`"></span>
        <div class="episode-select-bar__actions">
            <button type="button" @click="selectedEpisodes = []" class="btn btn--secondary btn--sm">Clear</button>
            <button type="button" @click="openEpisodeBulkWatch()" class="btn btn--primary btn--sm">Mark watched</button>
        </div>
    </div>

    {{-- Add Watch modal --}}
    <div class="modal" x-show="watchOpen" x-transition style="display:none;">
        <div class="modal__backdrop" @click="watchOpen = false; pendingEpisodeId = null"></div>
        <div class="modal__panel">
            <div class="modal__header">
                <h2 class="modal__title" x-text="watchUpTo ? 'Mark all up to here' : 'Mark as watched'"></h2>
                <button @click="watchOpen = false; pendingEpisodeId = null" class="btn btn--icon btn--secondary" type="button">&times;</button>
            </div>
            <div class="text-sm text-[var(--color-text-muted)] mb-4" x-text="pendingEpisodeName" x-show="pendingEpisodeName"></div>
            <div class="flex flex-col gap-4">
                <div class="form-group">
                    <label class="form-label">When did you watch?</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="watchDateMode" value="exact"> Exact date
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="watchDateMode" value="month_year"> Month + Year
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="watchDateMode" value="year"> Year only
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="watchDateMode" value="none"> No date
                        </label>
                    </div>
                </div>
                <div class="form-group" x-show="watchDateMode === 'exact'">
                    <input type="date" x-model="watchDate" class="form-input"
                           max="{{ today()->format('Y-m-d') }}"
                           x-effect="if (watchOpen && watchDateMode === 'exact') $nextTick(() => $el.focus())">
                </div>
                <div class="form-group" x-show="watchDateMode === 'month_year'">
                    <div class="flex gap-2">
                        <select x-model="watchMonth" class="form-select" style="flex: 1; min-width: 0;">
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                        <input type="number" x-model="watchYear" class="form-input" style="width: 5rem;"
                               min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                    </div>
                </div>
                <div class="form-group" x-show="watchDateMode === 'year'">
                    <input type="number" x-model="watchYear" class="form-input"
                           min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" @click="watchOpen = false; pendingEpisodeId = null" class="btn btn--secondary">Cancel</button>
                <button type="button" @click="addWatch()" class="btn btn--primary">Save</button>
            </div>
        </div>
    </div>

    {{-- Season bulk mark watched modal --}}
    <div class="modal" x-show="seasonBulkOpen" x-transition style="display:none;">
        <div class="modal__backdrop" @click="seasonBulkOpen = false"></div>
        <div class="modal__panel">
            <div class="modal__header">
                <h2 class="modal__title">Mark season as watched</h2>
                <button @click="seasonBulkOpen = false" class="btn btn--icon btn--secondary" type="button">&times;</button>
            </div>
            <p class="text-sm text-[var(--color-text-muted)] mb-4">
                This will mark all episodes of <strong x-text="pendingSeasonName"></strong> as watched once.
            </p>
            <div class="flex flex-col gap-4">
                <div class="form-group">
                    <label class="form-label">When did you watch?</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="seasonBulkDateMode" value="month_year"> Month + Year
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="seasonBulkDateMode" value="year"> Year only
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="seasonBulkDateMode" value="exact"> Exact date
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="seasonBulkDateMode" value="none"> No date
                        </label>
                    </div>
                </div>
                <div class="form-group" x-show="seasonBulkDateMode === 'month_year'">
                    <div class="flex gap-2">
                        <select x-model="seasonBulkMonth" class="form-select" style="flex: 1; min-width: 0;">
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                        <input type="number" x-model="seasonBulkYear" class="form-input" style="width: 5rem;"
                               min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                    </div>
                </div>
                <div class="form-group" x-show="seasonBulkDateMode === 'year'">
                    <input type="number" x-model="seasonBulkYear" class="form-input"
                           min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                </div>
                <div class="form-group" x-show="seasonBulkDateMode === 'exact'">
                    <input type="date" x-model="seasonBulkDate" class="form-input" max="{{ today()->format('Y-m-d') }}">
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" @click="seasonBulkOpen = false" class="btn btn--secondary">Cancel</button>
                <button type="button" @click="bulkWatchSeason()" class="btn btn--primary">Mark all watched</button>
            </div>
        </div>
    </div>

    {{-- Episode selection bulk mark watched modal --}}
    <div class="modal" x-show="episodeBulkOpen" x-transition style="display:none;">
        <div class="modal__backdrop" @click="episodeBulkOpen = false"></div>
        <div class="modal__panel">
            <div class="modal__header">
                <h2 class="modal__title">Mark selected episodes as watched</h2>
                <button @click="episodeBulkOpen = false" class="btn btn--icon btn--secondary" type="button">&times;</button>
            </div>
            <p class="text-sm text-[var(--color-text-muted)] mb-4">
                This will mark <strong x-text="selectedEpisodes.length"></strong>
                <span x-text="selectedEpisodes.length === 1 ? 'episode' : 'episodes'"></span> as watched once.
            </p>
            <div class="flex flex-col gap-4">
                <div class="form-group">
                    <label class="form-label">When did you watch?</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="episodeBulkDateMode" value="month_year"> Month + Year
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="episodeBulkDateMode" value="year"> Year only
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="episodeBulkDateMode" value="exact"> Exact date
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="episodeBulkDateMode" value="none"> No date
                        </label>
                    </div>
                </div>
                <div class="form-group" x-show="episodeBulkDateMode === 'month_year'">
                    <div class="flex gap-2">
                        <select x-model="episodeBulkMonth" class="form-select" style="flex: 1; min-width: 0;">
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                        <input type="number" x-model="episodeBulkYear" class="form-input" style="width: 5rem;"
                               min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                    </div>
                </div>
                <div class="form-group" x-show="episodeBulkDateMode === 'year'">
                    <input type="number" x-model="episodeBulkYear" class="form-input"
                           min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                </div>
                <div class="form-group" x-show="episodeBulkDateMode === 'exact'">
                    <input type="date" x-model="episodeBulkDate" class="form-input" max="{{ today()->format('Y-m-d') }}">
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" @click="episodeBulkOpen = false" class="btn btn--secondary">Cancel</button>
                <button type="button" @click="bulkWatchEpisodes()" class="btn btn--primary">Mark watched</button>
            </div>
        </div>
    </div>

    {{-- Bulk mark watched modal --}}
    <div class="modal" x-show="bulkOpen" x-transition style="display:none;">
        <div class="modal__backdrop" @click="bulkOpen = false"></div>
        <div class="modal__panel">
            <div class="modal__header">
                <h2 class="modal__title">Mark all episodes as watched</h2>
                <button @click="bulkOpen = false" class="btn btn--icon btn--secondary" type="button">&times;</button>
            </div>
            <p class="text-sm text-[var(--color-text-muted)] mb-4">
                This will mark all episodes of <strong>{{ $series->name_en ?? $series->name }}</strong> as watched once.
            </p>
            <div class="flex flex-col gap-4">
                <div class="form-group">
                    <label class="form-label">When did you watch?</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="bulkDateMode" value="month_year"> Month + Year
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="bulkDateMode" value="year"> Year only
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="bulkDateMode" value="exact"> Exact date
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="bulkDateMode" value="none"> No date
                        </label>
                    </div>
                </div>
                <div class="form-group" x-show="bulkDateMode === 'month_year'">
                    <div class="flex gap-2">
                        <select x-model="bulkMonth" class="form-select" style="flex: 1; min-width: 0;">
                            <option value="1">January</option>
                            <option value="2">February</option>
                            <option value="3">March</option>
                            <option value="4">April</option>
                            <option value="5">May</option>
                            <option value="6">June</option>
                            <option value="7">July</option>
                            <option value="8">August</option>
                            <option value="9">September</option>
                            <option value="10">October</option>
                            <option value="11">November</option>
                            <option value="12">December</option>
                        </select>
                        <input type="number" x-model="bulkYear" class="form-input" style="width: 5rem;"
                               min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                    </div>
                </div>
                <div class="form-group" x-show="bulkDateMode === 'year'">
                    <input type="number" x-model="bulkYear" class="form-input"
                           min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                </div>
                <div class="form-group" x-show="bulkDateMode === 'exact'">
                    <input type="date" x-model="bulkDate" class="form-input" max="{{ today()->format('Y-m-d') }}">
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" @click="bulkOpen = false" class="btn btn--secondary">Cancel</button>
                <button type="button" @click="bulkWatch()" class="btn btn--primary">Mark all watched</button>
            </div>
        </div>
    </div>

</div>

</x-layouts.app>
