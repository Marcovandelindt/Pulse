<x-layouts.app title="Favorite Actors">

    <x-layout.page-header title="Favorite Actors">
        <x-slot:actions>
            <a href="{{ route('actors.index') }}" class="btn btn--secondary btn--sm">All actors</a>
        </x-slot:actions>
    </x-layout.page-header>

    @if ($people->isEmpty())
        <x-ui.empty-state
            icon="heart"
            title="No favorite actors yet"
            description="Mark actors as favorite from their profile page or from any cast list."
        />
    @else
        <div x-data="{
            search: '',
            modal: false,
            loading: false,
            actor: null,
            results: [],
            async discover(name, url) {
                this.actor = name;
                this.results = [];
                this.modal = true;
                this.loading = true;
                try {
                    const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    this.results = await r.json();
                } finally {
                    this.loading = false;
                }
            },
            async add(item) {
                item.adding = true;
                const r = await fetch(item.add_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ tmdb_id: item.tmdb_id }),
                });
                const data = await r.json();
                item.added = true;
                item.adding = false;
                item.show_url = data.show_url ?? null;
            }
        }" @keydown.escape.window="modal = false">

            <input
                type="search"
                x-model="search"
                placeholder="Search favorite actors…"
                class="cast-search-input mb-4"
            >

            <div class="media-cast media-cast--grid">
                @foreach ($people as $person)
                    <div
                        class="media-cast__item"
                        data-name="{{ Str::lower(($person->name_en ?? $person->name) . ' ' . $person->name) }}"
                        x-data="{ favorite: true }"
                        x-show="!search || $el.dataset.name.includes(search.toLowerCase())"
                    >
                        <button
                            class="media-cast__member media-cast__member--discover"
                            @click="discover(
                                '{{ addslashes($person->name_en ?? $person->name) }}',
                                '{{ route('actors.discover', $person) }}'
                            )"
                            title="Discover new titles"
                        >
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
                            <div class="media-cast__role">
                                {{ $person->movies_count }} {{ Str::plural('movie', $person->movies_count) }}
                                · {{ $person->tv_series_count }} {{ Str::plural('series', $person->tv_series_count) }}
                            </div>
                        </button>

                        <a href="{{ route('actors.show', $person) }}" class="media-cast__profile-link" title="View profile">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:0.75rem;height:0.75rem;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                            </svg>
                        </a>

                        <button
                            class="media-cast__favorite-btn media-cast__favorite-btn--active"
                            title="Remove from favorites"
                            @click.prevent="
                                fetch('{{ route('actors.favorite.toggle', $person) }}', {
                                    method: 'PATCH',
                                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                                })
                                .then(r => r.json())
                                .then(data => {
                                    if (!data.is_favorite) $el.closest('.media-cast__item').remove()
                                })
                            "
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:0.875rem;height:0.875rem;">
                                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                            </svg>
                        </button>
                    </div>
                @endforeach
            </div>

            {{-- Discover modal --}}
            <div
                x-show="modal"
                x-transition.opacity
                class="discover-modal__backdrop"
                @click.self="modal = false"
                style="display:none;"
            >
                <div class="discover-modal" @click.stop>
                    <div class="discover-modal__header">
                        <div>
                            <div class="discover-modal__title" x-text="actor"></div>
                            <div class="discover-modal__subtitle">Movies &amp; series not yet in your collection</div>
                        </div>
                        <button class="discover-modal__close" @click="modal = false">&times;</button>
                    </div>

                    <div class="discover-modal__body">
                        <div x-show="loading" class="discover-modal__loading">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" style="width:1.5rem;height:1.5rem;animation:spin 1s linear infinite;">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" opacity=".25"/>
                                <path fill="currentColor" opacity=".75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Loading…
                        </div>

                        <template x-if="!loading && results.length === 0">
                            <div class="discover-modal__empty">Nothing new to discover — you have everything!</div>
                        </template>

                        <div x-show="!loading && results.length > 0" class="discover-modal__grid">
                            <template x-for="item in results" :key="item.tmdb_id + item.media_type">
                                <div class="discover-item">
                                    <div class="discover-item__poster-wrap">
                                        <img
                                            :src="item.poster_url ?? '{{ asset('cast-placeholder.svg') }}'"
                                            :alt="item.title"
                                            class="discover-item__poster"
                                        >
                                        <span class="discover-item__type" :class="item.media_type === 'movie' ? 'discover-item__type--movie' : 'discover-item__type--tv'" x-text="item.media_type === 'movie' ? 'Film' : 'TV'"></span>
                                    </div>
                                    <div class="discover-item__info">
                                        <div class="discover-item__title">
                                            <a :href="item.tmdb_url" target="_blank" rel="noopener" class="discover-item__tmdb-link" x-text="item.title"></a>
                                            <template x-if="item.original_title">
                                                <span class="discover-item__original" x-text="'(' + item.original_title + ')'"></span>
                                            </template>
                                        </div>
                                        <div class="discover-item__meta">
                                            <span x-text="item.year ?? '—'"></span>
                                            <template x-if="item.rating">
                                                <span class="discover-item__rating" x-text="'★ ' + item.rating"></span>
                                            </template>
                                            <template x-if="item.character">
                                                <span x-text="'· ' + item.character"></span>
                                            </template>
                                        </div>
                                        <template x-if="item.genres && item.genres.length">
                                            <div class="discover-item__genres">
                                                <template x-for="genre in item.genres" :key="genre">
                                                    <span class="discover-item__genre" x-text="genre"></span>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="item.overview">
                                            <div class="discover-item__overview" x-text="item.overview"></div>
                                        </template>
                                    </div>
                                    <div class="discover-item__action">
                                        <template x-if="item.added">
                                            <a :href="item.show_url ?? '#'" class="btn btn--secondary btn--sm" target="_blank">View &rarr;</a>
                                        </template>
                                        <template x-if="!item.added">
                                            <button
                                                class="btn btn--primary btn--sm"
                                                :disabled="item.adding"
                                                x-text="item.adding ? 'Adding…' : 'Add'"
                                                @click="add(item)"
                                            ></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @endif

</x-layouts.app>
