<x-layouts.app title="{{ $person->name_en ?? $person->name }}">

    <x-layout.page-header :title="$person->name" :subtitle="$person->name_en">
        <x-slot:actions>
            <button
                class="btn btn--secondary btn--sm"
                x-data="{ favorite: {{ $person->is_favorite ? 'true' : 'false' }} }"
                :class="favorite ? 'btn--favorite-active' : ''"
                title="Toggle favorite"
                @click="
                    fetch('{{ route('actors.favorite.toggle', $person) }}', {
                        method: 'PATCH',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                    })
                    .then(r => r.json())
                    .then(data => { favorite = data.is_favorite })
                "
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" style="width:0.875rem;height:0.875rem;flex-shrink:0;" :fill="favorite ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                </svg>
                <span x-text="favorite ? 'Favorited' : 'Add to favorites'"></span>
            </button>
            <a href="javascript:history.back()" class="btn btn--secondary btn--sm">&larr; Back</a>
        </x-slot:actions>
    </x-layout.page-header>

    {{-- Profile card --}}
    <x-ui.card class="mb-6">
        <div class="people-profile">
            <img
                src="{{ $person->profile_url ?? asset('cast-placeholder.svg') }}"
                alt="{{ $person->name }}"
                class="people-profile__photo"
            >

            <div class="people-profile__stats">
                <div class="people-profile__stat">
                    <div class="people-profile__stat-value">{{ $movies->count() }}</div>
                    <div class="people-profile__stat-label">movies</div>
                </div>
                <div class="people-profile__stat">
                    <div class="people-profile__stat-value">{{ $totalMovieWatches }}</div>
                    <div class="people-profile__stat-label">movie watches</div>
                </div>
                <div class="people-profile__stat">
                    <div class="people-profile__stat-value">{{ $tvSeries->count() }}</div>
                    <div class="people-profile__stat-label">TV series</div>
                </div>
                <div class="people-profile__stat">
                    <div class="people-profile__stat-value">{{ $totalEpisodesWatched }}</div>
                    <div class="people-profile__stat-label">episodes watched</div>
                </div>
                @if ($firstSeen)
                    <div class="people-profile__stat">
                        <div class="people-profile__stat-value">{{ $firstSeen->format('d M Y') }}</div>
                        <div class="people-profile__stat-label">first seen</div>
                    </div>
                @endif
                @if ($lastSeen)
                    <div class="people-profile__stat">
                        <div class="people-profile__stat-value">{{ $lastSeen->format('d M Y') }}</div>
                        <div class="people-profile__stat-label">last seen</div>
                    </div>
                @endif
            </div>
        </div>
    </x-ui.card>

    {{-- Films --}}
    @if ($movies->isNotEmpty())
        <x-ui.card title="Films ({{ $movies->count() }})" class="mb-6">
            <div class="media-cast media-cast--grid">
                @foreach ($movies as $movie)
                    <a href="{{ route('movies.show', $movie) }}" class="media-cast__member">
                        @if ($movie->poster_url)
                            <img src="{{ $movie->poster_url }}" alt="{{ $movie->title }}" class="media-cast__photo">
                        @else
                            <div class="media-cast__photo media-cast__photo--empty"></div>
                        @endif
                        <div class="media-cast__name">{{ $movie->title }}</div>
                        @if ($movie->pivot->character)
                            <div class="media-cast__role">{{ $movie->pivot->character }}</div>
                        @elseif ($movie->pivot->job)
                            <div class="media-cast__role">{{ $movie->pivot->job }}</div>
                        @endif
                        @if ($movie->watches->count() > 1)
                            <div class="media-cast__episodes">{{ $movie->watches->count() }}×</div>
                        @endif
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- TV Series --}}
    @if ($tvSeries->isNotEmpty())
        <x-ui.card title="TV Series ({{ $tvSeries->count() }})">
            <div class="people-series-list">
                @foreach ($tvSeries as $show)
                    <a href="{{ route('tv.show', $show) }}" class="people-series-item">
                        @if ($show->poster_url)
                            <img src="{{ $show->poster_url }}" alt="{{ $show->name }}" class="people-series-item__poster">
                        @else
                            <div class="people-series-item__poster people-series-item__poster--empty"></div>
                        @endif
                        <div class="people-series-item__info">
                            <div class="people-series-item__name">{{ $show->name_en ?? $show->name }}</div>
                            @if ($show->pivot->character)
                                <div class="people-series-item__role">{{ $show->pivot->character }}</div>
                            @elseif ($show->pivot->job)
                                <div class="people-series-item__role">{{ $show->pivot->job }}</div>
                            @endif
                            <div class="people-series-item__meta">
                                @if ($show->pivot->episode_count)
                                    <span>{{ $show->pivot->episode_count }} ep in series</span>
                                @endif
                                @if ($show->episodes_watched > 0)
                                    <span class="text-green-400">{{ $show->episodes_watched }} watched</span>
                                @endif
                            </div>
                        </div>
                        <div class="people-series-item__right">
                            @if ($show->episodes_watched > 0)
                                <div class="people-series-item__completion">{{ round($show->completion_percentage) }}%</div>
                            @endif
                            @if ($show->last_watched_at)
                                <div class="people-series-item__date">{{ $show->last_watched_at->format('d M Y') }}</div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

</x-layouts.app>
