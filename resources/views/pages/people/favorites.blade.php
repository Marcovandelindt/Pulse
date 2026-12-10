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
        <div x-data="{ search: '' }">
            <input
                type="search"
                x-model="search"
                placeholder="Search favorite actors…"
                class="cast-search-input mb-4"
                autofocus
            >

        <div class="media-cast media-cast--grid">
            @foreach ($people as $person)
                <div
                    class="media-cast__item"
                    data-name="{{ Str::lower(($person->name_en ?? $person->name) . ' ' . $person->name) }}"
                    x-data="{ favorite: true }"
                    x-show="!search || $el.dataset.name.includes(search.toLowerCase())"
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
                        <div class="media-cast__role">
                            {{ $person->movies_count }} {{ Str::plural('movie', $person->movies_count) }}
                            · {{ $person->tv_series_count }} {{ Str::plural('series', $person->tv_series_count) }}
                        </div>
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
        </div>
    @endif

</x-layouts.app>
