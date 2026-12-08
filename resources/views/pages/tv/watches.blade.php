<x-layouts.app title="Watch History — {{ $series->name_en ?? $series->name }}">

    <x-layout.page-header title="{{ $series->name_en ?? $series->name }}">
        <x-slot:subtitle>Watch history</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('tv.show', $series) }}" class="btn btn--secondary btn--sm">← Back</a>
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

    {{-- Season filter --}}
    @if($seasons->count() > 1)
        <form method="GET" action="{{ route('tv.watches.index', $series) }}"
              class="mb-4 flex flex-wrap items-end gap-3">
            <div class="flex flex-col gap-1.5">
                <label class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Season</label>
                <select name="season" class="form-input" style="min-width: 160px;">
                    <option value="">All seasons</option>
                    @foreach($seasons as $season)
                        <option value="{{ $season->id }}" @selected($seasonId == $season->id)>
                            {{ $season->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 items-end pb-px">
                <button type="submit" class="btn btn--primary btn--sm">Filter</button>
                @if($seasonId)
                    <a href="{{ route('tv.watches.index', $series) }}" class="btn btn--secondary btn--sm">Clear</a>
                @endif
            </div>
        </form>
    @endif

    <x-ui.card title="All watches">
        @if($watches->isEmpty())
            <x-ui.empty-state title="No watches yet" description="Mark episodes as watched on the series page." />
        @else
            <div class="tv-watch-list">
                @foreach($watches as $watch)
                    @php $ep = $watch->episode; @endphp
                    <div class="tv-watch-item">
                        <div class="tv-watch-item__thumb">
                            @if($series->poster_url)
                                <img src="{{ $series->poster_url }}" alt="{{ $series->name }}" class="tv-watch-item__thumb-img">
                            @else
                                <div class="tv-watch-item__thumb-placeholder"></div>
                            @endif
                        </div>
                        <div class="tv-watch-item__body">
                            <div class="tv-watch-item__title-row">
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
