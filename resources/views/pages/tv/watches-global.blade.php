<x-layouts.app title="Watch History — TV">

    <x-layout.page-header title="TV Watch History">
        <x-slot:actions>
            <a href="{{ route('tv.index') }}" class="btn btn--secondary btn--sm">← Back</a>
        </x-slot:actions>
    </x-layout.page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
        <x-stats.stat-card
            label="Total watches"
            :value="number_format($watches->total())"
            icon="eye"
        />
        <x-stats.stat-card
            label="Unique episodes"
            :value="number_format($watches->getCollection()->pluck('tv_episode_id')->unique()->count())"
            icon="film"
        />
    </div>

    {{-- Series filter --}}
    <form method="GET" action="{{ route('tv.watches.global') }}"
          class="mb-4 flex flex-wrap items-end gap-3">
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Series</label>
            <select name="series" class="form-input" style="min-width: 200px;">
                <option value="">All series</option>
                @foreach($allSeries as $s)
                    <option value="{{ $s->id }}" @selected($seriesId == $s->id)>
                        {{ $s->name_en ?? $s->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 items-end pb-px">
            <button type="submit" class="btn btn--primary btn--sm">Filter</button>
            @if($seriesId)
                <a href="{{ route('tv.watches.global') }}" class="btn btn--secondary btn--sm">Clear</a>
            @endif
        </div>
    </form>

    <x-ui.card title="All watches">
        @if($watches->isEmpty())
            <x-ui.empty-state title="No watches yet" description="Mark episodes as watched on a series page." />
        @else
            <div class="tv-watch-list">
                @foreach($watches as $watch)
                    @php $ep = $watch->episode; $poster = $ep->season->series->poster_url; @endphp
                    <div class="tv-watch-item">
                        <div class="tv-watch-item__thumb">
                            @if($poster)
                                <img src="{{ $poster }}" alt="{{ $ep->season->series->name }}" class="tv-watch-item__thumb-img">
                            @else
                                <div class="tv-watch-item__thumb-placeholder"></div>
                            @endif
                        </div>
                        <div class="tv-watch-item__body">
                            <div class="tv-watch-item__title-row">
                                <a href="{{ route('tv.show', $ep->season->series) }}"
                                   class="tv-watch-item__series-name">
                                    {{ $ep->season->series->name_en ?? $ep->season->series->name }}
                                </a>
                                <span class="tv-watch-item__sep">·</span>
                                <span class="tv-watch-item__season">{{ $ep->season->name }}</span>
                                <span class="tv-watch-item__sep">·</span>
                                <span class="tv-watch-item__ep-num">E{{ str_pad($ep->episode_number, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <div class="tv-watch-item__ep-name">{{ $ep->name }}</div>
                            <div class="tv-watch-item__meta">
                                <span class="tv-watch-item__date">{{ $watch->formattedWatchedAt() }}</span>
                                @if($ep->runtime)
                                    <span class="tv-watch-item__sep">·</span>
                                    <span class="tv-watch-item__runtime">{{ $ep->runtime }} min</span>
                                @endif
                                @if($watch->rating)
                                    <span class="tv-watch-item__sep">·</span>
                                    <span class="tv-watch-item__rating">★ {{ $watch->rating }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                {{ $watches->links() }}
            </div>
        @endif
    </x-ui.card>

</x-layouts.app>
