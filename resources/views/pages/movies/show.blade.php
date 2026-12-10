<x-layouts.app title="{{ $movie->title }}">

<div
    x-data="movieShow({
        watches: @js($watchesForAlpine),
        routes: {
            store:   '{{ route('movies.watches.store', $movie) }}',
            destroy: '{{ route('movies.destroy', $movie) }}',
            refresh: '{{ route('movies.refresh', $movie) }}',
            index:   '{{ route('movies.index') }}',
        },
    })"
    @keydown.escape.window="watchOpen = false"
    @keydown.enter.window="if (watchOpen) addWatch()"
>

    {{-- Backdrop hero --}}
    @if ($movie->backdrop_url)
        <div class="media-hero media-hero--centered" style="background-image: url('{{ $movie->backdrop_url }}')">
            <div class="media-hero__overlay"></div>
        </div>
    @endif

    <div class="media-detail">

        {{-- Poster + info --}}
        <div class="media-detail__main">
            <div class="media-detail__poster-wrap">
                @if ($movie->poster_url)
                    <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="media-detail__poster">
                @endif
            </div>

            <div class="media-detail__info">
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <h1 class="media-detail__title">{{ $movie->title }}</h1>
                        @if ($movie->original_title !== $movie->title)
                            <div class="media-detail__original-title">{{ $movie->original_title }}</div>
                        @endif
                    </div>
                    <div class="flex gap-2 flex-wrap justify-end shrink-0">
                        <button @click="watchOpen = true" class="btn btn--primary btn--sm">+ Mark watched</button>
                        <button @click="refreshMovie()" class="btn btn--secondary btn--sm">↻ Refresh cast</button>
                        <form method="POST" action="{{ route('movies.backdrop', $movie) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="backdrop" id="movie-backdrop-input" accept="image/*" class="hidden" onchange="this.form.submit()">
                            <button type="button" onclick="document.getElementById('movie-backdrop-input').click()" class="btn btn--secondary btn--sm">🖼 Backdrop</button>
                        </form>
                        <button @click="deleteMovie()" class="btn btn--danger btn--sm">Remove</button>
                        <a href="{{ route('movies.index') }}" class="btn btn--secondary btn--sm">&larr; Back</a>
                    </div>
                </div>

                <div class="media-detail__meta-row">
                    @if ($movie->release_date) <span>{{ $movie->release_date->format('d M Y') }}</span> @endif
                    @if ($movie->runtime)
                        <span>{{ intdiv($movie->runtime, 60) }}h {{ $movie->runtime % 60 }}m</span>
                    @endif
                    @if ($movie->original_language) <span>{{ strtoupper($movie->original_language) }}</span> @endif
                    @if ($movie->vote_average) <span>★ {{ $movie->vote_average }}</span> @endif
                </div>

                @if ($movie->genres)
                    <div class="media-detail__genres">
                        @foreach ($movie->genres as $genre)
                            <span class="badge badge--muted">{{ $genre }}</span>
                        @endforeach
                    </div>
                @endif

                @if ($movie->overview)
                    <p class="media-detail__overview">{{ $movie->overview }}</p>
                @endif

                <div class="media-detail__stats-row">
                    <div class="media-detail__stat">
                        <div class="media-detail__stat-value" x-text="watches.length">{{ $movie->watch_count }}</div>
                        <div class="media-detail__stat-label">times watched</div>
                    </div>
                    @php $singleWatch = $movie->watches->count() === 1 ? $movie->watches->first() : null; @endphp
                    @if ($singleWatch && $singleWatch->watched_at && ! $singleWatch->year_only)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">{{ $singleWatch->watched_at->translatedFormat('l') }}</div>
                            <div class="media-detail__stat-label">watched at</div>
                        </div>
                    @endif
                    @if ($totalRuntime > 0)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">{{ round($totalRuntime / 60, 1) }}h</div>
                            <div class="media-detail__stat-label">total watch time</div>
                        </div>
                    @endif
                    @if ($averageRating)
                        <div class="media-detail__stat">
                            <div class="media-detail__stat-value">{{ round((float) $averageRating, 1) }}</div>
                            <div class="media-detail__stat-label">avg rating</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Directors --}}
        @if ($directors->isNotEmpty())
            <div class="media-directors mt-6">
                @foreach ($directors as $director)
                    <a href="{{ route('actors.show', $director) }}" class="media-director">
                        <img
                            src="{{ $director->profile_url ?? asset('cast-placeholder.svg') }}"
                            alt="{{ $director->name }}"
                            class="media-director__photo"
                        >
                        <div>
                            <div class="media-director__name">
                                {{ $director->name }}
                                @if($director->name_en)
                                    <span class="media-cast__name-romanized">({{ $director->name_en }})</span>
                                @endif
                            </div>
                            <div class="media-director__label">Director</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Cast --}}
        @if ($movie->people->isNotEmpty())
            <div x-data="{ castSearch: '' }">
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
                        @foreach ($movie->people as $person)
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
                            </div>
                        @endforeach
                    </div>

                    @if ($movie->people->count() > 20)
                        <button
                            x-show="!castSearch"
                            @click="showAllCast = !showAllCast"
                            class="btn btn--secondary btn--sm mt-4"
                            x-text="showAllCast ? 'Show less' : 'Show {{ $movie->people->count() - 20 }} more'"
                        ></button>
                    @endif
                </x-ui.card>
            </div>
        @endif

        {{-- Watch history --}}
        <x-ui.card title="Watch history" class="mt-6">
            <template x-if="watches.length === 0">
                <div class="text-sm text-[var(--color-text-muted)] py-2">Not watched yet.</div>
            </template>
            <template x-if="watches.length > 0">
                <div class="flex flex-wrap gap-2">
                    <template x-for="watch in watches" :key="watch.id">
                        <span class="ep-watch-badge ep-watch-badge--lg">
                            <span class="ep-watch-badge__date" x-text="watch.date || 'Somewhere in your life'"></span>
                            <span class="ep-watch-badge__rating" x-show="watch.rating" x-text="'· ★' + watch.rating"></span>
                            <button
                                class="ep-watch-badge__delete"
                                @click="deleteWatch(watch.id)"
                                title="Delete watch"
                            >&times;</button>
                        </span>
                    </template>
                </div>
            </template>
        </x-ui.card>

    </div>

    {{-- Add Watch modal --}}
    <div class="modal" x-show="watchOpen" x-transition style="display:none;">
        <div class="modal__backdrop" @click="watchOpen = false"></div>
        <div class="modal__panel">
            <div class="modal__header">
                <h2 class="modal__title">Mark as watched</h2>
                <button @click="watchOpen = false" class="btn btn--icon btn--secondary" type="button">&times;</button>
            </div>
            <div class="flex flex-col gap-4">
                <div class="form-group">
                    <label class="form-label">When did you watch?</label>
                    <div class="flex flex-col gap-2 mt-2">
                        <label class="flex items-center gap-2 text-sm text-[var(--color-text-muted)] cursor-pointer">
                            <input type="radio" x-model="watchDateMode" value="exact"> Exact date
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
                <div class="form-group" x-show="watchDateMode === 'year'">
                    <input type="number" x-model="watchYear" class="form-input"
                           min="1900" max="{{ today()->year }}" placeholder="{{ today()->year }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Rating (1–10)</label>
                    <input type="number" x-model="watchRating" class="form-input" min="1" max="10" placeholder="Optional">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea x-model="watchNotes" class="form-textarea" rows="3" placeholder="Optional…"></textarea>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" @click="watchOpen = false" class="btn btn--secondary">Cancel</button>
                <button type="button" @click="addWatch()" class="btn btn--primary">Save</button>
            </div>
        </div>
    </div>

</div>

</x-layouts.app>
