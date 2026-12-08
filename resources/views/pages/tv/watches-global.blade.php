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
                    <div class="tv-watch-item">
                        <div class="tv-watch-item__date">
                            {{ $watch->formattedWatchedAt() }}
                        </div>
                        <div class="tv-watch-item__series">
                            <a href="{{ route('tv.show', $watch->episode->season->series) }}"
                               class="tv-watch-item__series-name">
                                {{ $watch->episode->season->series->name_en ?? $watch->episode->season->series->name }}
                            </a>
                        </div>
                        <div class="tv-watch-item__episode">
                            <span class="tv-watch-item__season">{{ $watch->episode->season->name }}</span>
                            <span class="tv-watch-item__sep">·</span>
                            <span class="tv-watch-item__ep-num">
                                E{{ str_pad($watch->episode->episode_number, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="tv-watch-item__ep-name">{{ $watch->episode->name }}</span>
                        </div>
                        @if($watch->rating)
                            <span class="tv-watch-item__rating">★ {{ $watch->rating }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                {{ $watches->links() }}
            </div>
        @endif
    </x-ui.card>

</x-layouts.app>
