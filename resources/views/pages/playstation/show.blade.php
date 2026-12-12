<x-layouts.app :title="$game->label">

    <div x-data="{
        isFavorite: {{ $game->is_favorite ? 'true' : 'false' }},
        toggleFavorite() {
            this.isFavorite = !this.isFavorite;
            fetch('{{ route('playstation.favorite', $game) }}', {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
            });
        }
    }">

    <x-layout.page-header :title="$game->label">
        <x-slot:actions>
            <button
                @click="toggleFavorite()"
                class="btn btn--secondary btn--sm"
                :class="{ 'btn--favorite-active': isFavorite }"
                x-text="isFavorite ? '★ Favorited' : '☆ Favorite'"
            ></button>
            <form method="POST" action="{{ route('playstation.fetch-trophies', $game) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn btn--secondary btn--sm">🏆 Fetch Trophies</button>
            </form>
            <form method="POST" action="{{ route('playstation.fetch-genres', $game) }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn btn--secondary btn--sm">🎮 Fetch Genres</button>
            </form>
            <a href="{{ route('playstation.edit', $game) }}" class="btn btn--secondary btn--sm">Edit</a>
            <a href="{{ route('playstation.index') }}"
               x-data
               x-init="$el.href = sessionStorage.getItem('ps_index_url') || $el.href"
               class="btn btn--secondary btn--sm">← Back</a>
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

    @php
        $fallbacks = ['ps1.jpg','ps2.webp','ps3.jpg','ps4.jpg','ps5.jpg'];
        $coverUrl  = $game->image_url ?? '/images/playstation/' . $fallbacks[$game->id % 5];
    @endphp

    <div class="gaming-hero mb-6">
        <div class="gaming-hero__cover">
            <img src="{{ $coverUrl }}" alt="{{ $game->label }}" class="gaming-hero__img">
        </div>
        <div class="gaming-hero__info">
            <div class="flex items-center gap-2 mb-2">
                <span class="gaming-platform-badge" style="background: {{ $game->platformColor() }}">
                    {{ $game->platform }}
                </span>
                @if($game->backlog_status)
                    <x-ui.badge :color="$game->backlog_status->color()">{{ $game->backlog_status->label() }}</x-ui.badge>
                @endif
                @if($game->main_story_completed)
                    <x-ui.badge color="green">Story Complete</x-ui.badge>
                @endif
            </div>
            <h2 class="text-2xl font-bold mb-1" style="color: var(--color-text-primary)">{{ $game->label }}</h2>
            @if($game->play_mode?->isNotEmpty())
                <div class="flex flex-wrap gap-1 mb-2">
                    @foreach($game->play_mode as $mode)
                        <x-ui.badge color="gray">{{ $mode->label() }}</x-ui.badge>
                    @endforeach
                </div>
            @endif
            @if($game->categories->isNotEmpty())
                <div class="flex flex-wrap gap-1 mb-3">
                    @foreach($game->categories as $category)
                        <x-ui.badge color="brand">{{ $category->name }}</x-ui.badge>
                    @endforeach
                </div>
            @endif
            <div class="flex flex-wrap gap-4">
                @if($game->user_rating)
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Your Rating</div>
                        <div class="text-lg font-bold" style="color: var(--color-text-primary)">{{ $game->user_rating }}/10</div>
                    </div>
                @endif
                @if($game->critic_rating)
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Critic Rating</div>
                        <div class="text-lg font-bold" style="color: var(--color-text-primary)">{{ $game->critic_rating }}/10</div>
                    </div>
                @endif
                @if($game->completion_minutes)
                    @php
                        $compH = intdiv((int) $game->completion_minutes, 60);
                        $compM = (int) $game->completion_minutes % 60;
                    @endphp
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Time to Complete</div>
                        <div class="text-lg font-bold" style="color: var(--color-text-primary)">
                            {{ $compH }}h{{ $compM > 0 ? ' ' . $compM . 'm' : '' }}
                        </div>
                    </div>
                @endif
                @if($game->completed_at)
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Completed</div>
                        <div class="text-lg font-bold" style="color: var(--color-text-primary)">
                            {{ $game->completed_at->format('d M Y') }}
                        </div>
                    </div>
                @endif
                @if($game->price)
                    <div>
                        <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Price</div>
                        <div class="text-lg font-bold" style="color: var(--color-text-primary)">€{{ number_format($game->price, 2) }}</div>
                    </div>
                    @if($game->price_per_hour !== null)
                        <div>
                            <div class="text-xs font-medium uppercase tracking-wide" style="color: var(--color-text-muted)">Per Hour</div>
                            <div class="text-lg font-bold" style="color: var(--color-text-primary)">€{{ number_format($game->price_per_hour, 2) }}</div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @php
        $trophyEarned = $game->trophyList->where('is_earned', true)->count();
        $trophyTotal  = $game->trophyList->count();
    @endphp

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4 mb-6">
        <x-stats.stat-card
            label="Hours Played"
            :value="number_format($game->calculated_hours, 1) . 'h'"
            :subtitle="$game->psn_total_minutes ? number_format($game->tracked_hours, 1) . 'h tracked' : null"
            icon="clock"
        />
        <x-stats.stat-card
            label="Sessions"
            :value="$game->calculated_sessions"
            icon="play"
        />
        <x-stats.stat-card
            label="Avg Session"
            :value="$game->formatted_avg_session"
            icon="clock"
        />
        <x-stats.stat-card
            label="Trophies"
            :value="$trophyTotal ? $trophyEarned . ' / ' . $trophyTotal : '—'"
            icon="heart"
        />
    </div>

    <x-ui.card title="Notes" class="mb-6"
        x-data="{ saved: true, original: {{ json_encode($game->notes ?? '') }} }"
    >
        <form method="POST" action="{{ route('playstation.notes.update', $game) }}">
            @csrf
            @method('PATCH')
            <textarea
                name="notes"
                rows="4"
                placeholder="Your thoughts on this game…"
                class="w-full text-sm rounded-lg px-3 py-2 resize-none"
                style="background: var(--color-bg-tertiary); border: 1px solid var(--color-border); color: var(--color-text-primary); outline: none;"
                x-on:input="saved = ($event.target.value === original)"
            >{{ old('notes', $game->notes) }}</textarea>
            <div class="flex items-center justify-between mt-2">
                <span class="text-xs" style="color: var(--color-text-muted);" x-show="!saved">Unsaved changes</span>
                <span class="text-xs" style="color: var(--color-text-muted);" x-show="saved && original !== ''">&check; Saved</span>
                <span></span>
                <button type="submit" class="btn btn--primary btn--sm">Save</button>
            </div>
        </form>
    </x-ui.card>

    @php
        $todosJson = $game->todos->map(fn ($t) => [
            'id'           => $t->id,
            'title'        => $t->title,
            'body'         => $t->body,
            'completed_at' => $t->completed_at?->toISOString(),
        ])->values();
    @endphp

    <div x-data="{
        todos: @js($todosJson),
        newTodo: '',
        submitting: false,
        editId: null,
        editInput: '',
        showCompleted: false,

        get pending() { return this.todos.filter(t => !t.completed_at); },
        get completed() { return this.todos.filter(t => !!t.completed_at); },

        csrf() { return document.querySelector('meta[name=csrf-token]').content; },

        async add() {
            const title = this.newTodo.trim();
            if (!title || this.submitting) return;
            this.submitting = true;
            const res = await fetch('{{ route('playstation.todos.store', $game) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                body: JSON.stringify({ title }),
            });
            const data = await res.json();
            this.todos.unshift(data.todo);
            this.newTodo = '';
            this.submitting = false;
        },

        async toggle(id) {
            const res = await fetch('/playstation/todos/' + id + '/toggle', {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': this.csrf() },
            });
            const data = await res.json();
            const todo = this.todos.find(t => t.id === id);
            if (todo) todo.completed_at = data.todo.completed_at;
        },

        startEdit(todo) {
            this.editId = todo.id;
            this.editInput = todo.title;
            this.$nextTick(() => this.$refs['edit_' + todo.id]?.focus());
        },

        async saveEdit(id) {
            const title = this.editInput.trim();
            if (!title) { this.editId = null; return; }
            const res = await fetch('/playstation/todos/' + id, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                body: JSON.stringify({ title }),
            });
            const data = await res.json();
            const todo = this.todos.find(t => t.id === id);
            if (todo) todo.title = data.todo.title;
            this.editId = null;
        },

        async remove(id) {
            await fetch('/playstation/todos/' + id, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': this.csrf() },
            });
            this.todos = this.todos.filter(t => t.id !== id);
        },
    }">
    <x-ui.card title="To-do" class="mb-6">
        <div class="game-todo-input-wrap">
            <input
                type="text"
                x-model="newTodo"
                @keydown.enter.prevent="add()"
                class="game-todo-input"
                placeholder="Add a reminder…"
                :disabled="submitting"
            >
            <button
                type="button"
                @click="add()"
                class="btn btn--primary btn--sm"
                :disabled="!newTodo.trim() || submitting"
            >Add</button>
        </div>

        {{-- Pending --}}
        <div class="game-todo-list" x-show="pending.length > 0">
            <template x-for="todo in pending" :key="todo.id">
                <div class="game-todo-item" @dblclick="startEdit(todo)">
                    <input
                        type="checkbox"
                        class="game-todo-item__check"
                        :checked="!!todo.completed_at"
                        @change="toggle(todo.id)"
                    >
                    <div class="game-todo-item__body">
                        <template x-if="editId !== todo.id">
                            <span class="game-todo-item__title" x-text="todo.title"></span>
                        </template>
                        <template x-if="editId === todo.id">
                            <input
                                type="text"
                                class="game-todo-input"
                                x-model="editInput"
                                :x-ref="'edit_' + todo.id"
                                @keydown.enter.prevent="saveEdit(todo.id)"
                                @keydown.escape.prevent="editId = null"
                                @blur="saveEdit(todo.id)"
                                style="padding: 0.25rem 0.5rem; font-size: 0.875rem;"
                            >
                        </template>
                        <div class="game-todo-item__note" x-show="todo.body && editId !== todo.id" x-text="todo.body"></div>
                    </div>
                    <div class="game-todo-item__actions">
                        <button type="button" class="btn btn--icon btn--secondary btn--sm" @click="remove(todo.id)" title="Delete">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-3.5 h-3.5">
                                <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193V3.75A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4zM8.58 7.72a.75.75 0 00-1.5.06l.3 7.5a.75.75 0 101.5-.06l-.3-7.5zm4.34.06a.75.75 0 10-1.5-.06l-.3 7.5a.75.75 0 101.5.06l.3-7.5z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <p
            class="text-sm"
            style="color: var(--color-text-muted);"
            x-show="pending.length === 0 && completed.length === 0"
        >No reminders yet. Add one above.</p>

        {{-- Completed --}}
        <template x-if="completed.length > 0">
            <div>
                <button
                    type="button"
                    class="game-todo-completed-toggle"
                    @click="showCompleted = !showCompleted"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-3.5 h-3.5" :style="showCompleted ? 'transform:rotate(90deg)' : ''">
                        <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                    <span x-text="'Done (' + completed.length + ')'"></span>
                </button>

                <div class="game-todo-list mt-1" x-show="showCompleted" x-transition>
                    <template x-for="todo in completed" :key="todo.id">
                        <div class="game-todo-item">
                            <input
                                type="checkbox"
                                class="game-todo-item__check"
                                :checked="!!todo.completed_at"
                                @change="toggle(todo.id)"
                            >
                            <div class="game-todo-item__body">
                                <span class="game-todo-item__title game-todo-item__title--done" x-text="todo.title"></span>
                            </div>
                            <div class="game-todo-item__actions">
                                <button type="button" class="btn btn--icon btn--secondary btn--sm" @click="remove(todo.id)" title="Delete">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-3.5 h-3.5">
                                        <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 006 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 10.23 1.482l.149-.022.841 10.518A2.75 2.75 0 007.596 19h4.807a2.75 2.75 0 002.742-2.53l.841-10.52.149.023a.75.75 0 00.23-1.482A41.03 41.03 0 0014 4.193V3.75A2.75 2.75 0 0011.25 1h-2.5zM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4zM8.58 7.72a.75.75 0 00-1.5.06l.3 7.5a.75.75 0 101.5-.06l-.3-7.5zm4.34.06a.75.75 0 10-1.5-.06l-.3 7.5a.75.75 0 101.5.06l.3-7.5z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </x-ui.card>
    </div>

    @if($monthlyStats->isNotEmpty())
        <x-ui.card title="Monthly Playtime" class="mb-6">
            <canvas
                data-chart="bar"
                data-chart-data="{{ json_encode([
                    'labels' => $monthlyStats->pluck('month'),
                    'values' => $monthlyStats->pluck('hours'),
                ]) }}"
                style="max-height: 200px;"
            ></canvas>
        </x-ui.card>
    @endif

    @if($game->trophyList->isNotEmpty())
        @php
            $trophyTypes = [
                'platinum' => ['label' => 'Platinum', 'emoji' => '💎'],
                'gold'     => ['label' => 'Gold',     'emoji' => '🥇'],
                'silver'   => ['label' => 'Silver',   'emoji' => '🥈'],
                'bronze'   => ['label' => 'Bronze',   'emoji' => '🥉'],
            ];
        @endphp
        <div x-data="{ search: '', earnedCount: {{ $trophyEarned }} }" @trophy-toggled="earnedCount += $event.detail.delta">
        <x-ui.card class="mb-6">
            <x-slot:title>
                Trophies
                <span style="color: var(--color-text-muted); font-weight: 400; font-size: 0.875rem;">
                    <span x-text="earnedCount">{{ $trophyEarned }}</span> / {{ $trophyTotal }}
                </span>
            </x-slot:title>

            <div class="trophy-search-wrap">
                <input
                    type="search"
                    x-model="search"
                    placeholder="Search trophies…"
                    class="trophy-search"
                >
            </div>

            @foreach($trophyTypes as $type => $meta)
                @php
                    $group   = $game->trophyList->where('type', $type);
                    $earned  = $group->where('is_earned', true)->sortByDesc('earned_at');
                    $locked  = $group->where('is_earned', false);
                    $ordered = $earned->merge($locked);
                @endphp
                @if($group->isNotEmpty())
                    <div class="trophy-group">
                        <div class="trophy-group__label">
                            {{ $meta['emoji'] }} {{ $meta['label'] }}
                            <span style="font-weight: 400; opacity: 0.6;">
                                {{ $earned->count() }} / {{ $group->count() }}
                            </span>
                        </div>
                        <div class="trophy-grid">
                            @foreach($ordered as $trophy)
                                <div
                                    class="trophy-item trophy-item--toggleable"
                                    x-data="{
                                        name: '{{ addslashes(strtolower($trophy->name)) }}',
                                        earned: {{ $trophy->is_earned ? 'true' : 'false' }},
                                        showDetail: false,
                                        notesOpen: {{ $trophy->user_notes ? 'true' : 'false' }},
                                        notes: @js($trophy->user_notes ?? ''),
                                        savedNotes: @js($trophy->user_notes ?? ''),
                                        toggle() {
                                            fetch('{{ route('playstation.trophies.toggle', $trophy) }}', {
                                                method: 'PATCH',
                                                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                                            })
                                            .then(r => r.json())
                                            .then(data => {
                                                this.earned = data.is_earned;
                                                this.$dispatch('trophy-toggled', { delta: data.is_earned ? 1 : -1 });
                                            });
                                        },
                                        saveNotes() {
                                            fetch('{{ route('playstation.trophies.notes', $trophy) }}', {
                                                method: 'PATCH',
                                                headers: {
                                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                                    'Content-Type': 'application/json',
                                                },
                                                body: JSON.stringify({ notes: this.notes }),
                                            })
                                            .then(r => r.json())
                                            .then(data => { this.savedNotes = data.user_notes ?? ''; });
                                        }
                                    }"
                                    x-show="!search || name.includes(search.toLowerCase())"
                                    :class="earned ? 'trophy-item--earned' : 'trophy-item--locked'"
                                    @click="toggle()"
                                    @mouseenter="showDetail = true"
                                    @mouseleave="showDetail = false"
                                >
                                    @if($trophy->icon_url)
                                        <img src="{{ $trophy->icon_url }}" alt="" class="trophy-item__icon">
                                    @else
                                        <div class="trophy-item__icon--placeholder" style="font-size: 1.25rem; color: {{ $trophy->typeColor() }}">
                                            {{ $meta['emoji'] }}
                                        </div>
                                    @endif
                                    <div class="trophy-item__info">
                                        <div class="trophy-item__name">{{ $trophy->name }}</div>
                                        @if($trophy->detail)
                                            <div class="trophy-item__detail">{{ $trophy->detail }}</div>
                                        @endif
                                        @if($trophy->hasProgress() && ! $trophy->is_earned)
                                            <div class="trophy-item__progress">
                                                <div class="trophy-item__progress-bar-wrap">
                                                    <div class="trophy-item__progress-bar" style="width: {{ $trophy->progressPercent() }}%; background: {{ $trophy->typeColor() }}"></div>
                                                </div>
                                                <span class="trophy-item__progress-label">
                                                    {{ number_format((int) $trophy->progress_value) }} / {{ number_format((int) $trophy->progress_target) }}
                                                    <span class="trophy-item__progress-pct">({{ $trophy->progressPercent() }}%)</span>
                                                </span>
                                            </div>
                                        @endif
                                        @if($trophy->rarityLabel())
                                            <div class="trophy-item__rarity" style="color: {{ $trophy->rarityColor() }}">
                                                {{ $trophy->rarityLabel() }}
                                                @if($trophy->earned_rate !== null)
                                                    <span class="trophy-item__rarity-rate">· {{ number_format((float) $trophy->earned_rate, 1) }}%</span>
                                                @endif
                                            </div>
                                        @endif
                                        @if($trophy->earned_at)
                                            <div class="trophy-item__earned-at">{{ $trophy->earned_at->format('l, d M Y, H:i') }}</div>
                                        @endif
                                    </div>
                                    <div class="trophy-item__badge" style="color: {{ $trophy->typeColor() }}" x-show="earned">✓</div>
                                    <button
                                        class="trophy-item__notes-btn"
                                        :class="{ 'trophy-item__notes-btn--active': savedNotes }"
                                        @click.stop="notesOpen = !notesOpen"
                                        title="Notes"
                                    >📝</button>
                                    @if($trophy->detail)
                                        <div class="trophy-item__tooltip" x-show="showDetail" x-cloak>{{ $trophy->detail }}</div>
                                    @endif
                                    <div
                                        class="trophy-item__notes-panel"
                                        x-show="notesOpen"
                                        @click.stop
                                        x-cloak
                                    >
                                        <textarea
                                            x-model="notes"
                                            rows="3"
                                            placeholder="Track your progress, visited locations, items collected…"
                                            class="trophy-item__notes-input"
                                        ></textarea>
                                        <div class="trophy-item__notes-footer">
                                            <span class="trophy-item__notes-status"
                                                  x-show="notes !== savedNotes"
                                                  style="color: var(--color-text-muted); font-size: 0.75rem;">
                                                Unsaved
                                            </span>
                                            <button @click="saveNotes()" class="btn btn--primary btn--sm">Save</button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </x-ui.card>
        </div>
    @endif

    @if($game->tracks->isNotEmpty())
        <x-ui.card title="Soundtrack" class="mb-6">
            <div class="space-y-2">
                @foreach($game->tracks as $track)
                    <div class="flex items-center gap-3 py-1">
                        @if($track->album?->image_url)
                            <img src="{{ $track->album->image_url }}" alt=""
                                 style="width: 2.25rem; height: 2.25rem; object-fit: cover; border-radius: var(--radius-sm); flex-shrink: 0;">
                        @endif
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('music.tracks.show', $track) }}"
                               class="text-sm font-medium truncate block hover:underline"
                               style="color: var(--color-text-primary)">{{ $track->title }}</a>
                            <div class="text-xs truncate" style="color: var(--color-text-muted)">
                                {{ $track->artists->pluck('name')->implode(', ') }}
                            </div>
                        </div>
                        <span class="text-xs flex-shrink-0" style="color: var(--color-text-muted)">
                            {{ $track->formatted_duration }}
                        </span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <div x-data="{
        uploadOpen: {{ $errors->has('image') ? 'true' : 'false' }},
        lightboxOpen: false,
        lightboxIndex: 0,
        lightboxImages: @js($game->images->map(fn ($img) => ['url' => $img->url, 'caption' => $img->caption])->values()),
        openLightbox(index) {
            this.lightboxIndex = index;
            this.lightboxOpen = true;
            document.body.style.overflow = 'hidden';
        },
        closeLightbox() {
            this.lightboxOpen = false;
            document.body.style.overflow = '';
        },
        lightboxNext() {
            this.lightboxIndex = (this.lightboxIndex + 1) % this.lightboxImages.length;
        },
        lightboxPrev() {
            this.lightboxIndex = (this.lightboxIndex - 1 + this.lightboxImages.length) % this.lightboxImages.length;
        },
    }">
    <x-ui.card class="mb-6">
        <x-slot:title>
            Gallery
            <span style="color: var(--color-text-muted); font-weight: 400; font-size: 0.875rem;">{{ $game->images->count() }}</span>
        </x-slot:title>
        <x-slot:action>
            <button @click="uploadOpen = !uploadOpen" class="btn btn--secondary btn--sm">+ Add image</button>
        </x-slot:action>

        <div x-show="uploadOpen" x-cloak class="mb-5 pb-5" style="border-bottom: 1px solid var(--color-border);">
            <form method="POST" action="{{ route('playstation.gallery.store', $game) }}" enctype="multipart/form-data" class="flex items-end gap-3 flex-wrap">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1" style="color: var(--color-text-muted);">Image</label>
                    <input type="file" name="image" accept="image/*" required class="form-input text-sm">
                </div>
                <div class="flex-1" style="min-width: 12rem;">
                    <label class="block text-xs font-medium mb-1" style="color: var(--color-text-muted);">Caption <span style="opacity:.5">(optional)</span></label>
                    <input type="text" name="caption" maxlength="255" placeholder="e.g. Final boss fight" class="form-input w-full">
                </div>
                <button type="submit" class="btn btn--primary btn--sm">Upload</button>
            </form>
            @error('image')
                <p class="mt-2 text-sm" style="color: #f87171;">{{ $message }}</p>
            @enderror
        </div>

        @if($game->images->isEmpty())
            <p class="text-sm" style="color: var(--color-text-muted);">No images yet. Add screenshots or artwork to build a gallery.</p>
        @else
            <div class="game-gallery">
                @foreach($game->images as $image)
                    <div class="game-gallery__item">
                        <img src="{{ $image->url }}"
                             alt="{{ $image->caption ?? $game->label }}"
                             class="game-gallery__img game-gallery__img--clickable"
                             @click="openLightbox({{ $loop->index }})">
                        @if($image->caption)
                            <div class="game-gallery__caption">{{ $image->caption }}</div>
                        @endif
                        <form method="POST" action="{{ route('playstation.gallery.destroy', [$game, $image]) }}" class="game-gallery__delete"
                              x-data @submit.prevent="if(confirm('Remove this image?')) $el.submit()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Remove">✕</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    {{-- Lightbox --}}
    <div
        class="lightbox"
        x-show="lightboxOpen"
        x-transition.opacity.duration.200ms
        @keydown.escape.window="closeLightbox()"
        @keydown.arrow-left.window="lightboxPrev()"
        @keydown.arrow-right.window="lightboxNext()"
        style="display:none;"
    >
        <div class="lightbox__backdrop" @click="closeLightbox()"></div>

        <button class="lightbox__close" @click="closeLightbox()">✕</button>

        <button class="lightbox__nav lightbox__nav--prev" @click="lightboxPrev()" x-show="lightboxImages.length > 1" style="display:none;">‹</button>
        <button class="lightbox__nav lightbox__nav--next" @click="lightboxNext()" x-show="lightboxImages.length > 1" style="display:none;">›</button>

        <div class="lightbox__content" @click.stop>
            <img :src="lightboxImages[lightboxIndex]?.url"
                 :alt="lightboxImages[lightboxIndex]?.caption ?? ''"
                 class="lightbox__image">
            <div class="lightbox__footer">
                <div class="lightbox__caption"
                     x-show="lightboxImages[lightboxIndex]?.caption"
                     x-text="lightboxImages[lightboxIndex]?.caption"
                     style="display:none;"></div>
                <div class="lightbox__counter"
                     x-show="lightboxImages.length > 1"
                     x-text="`${lightboxIndex + 1} / ${lightboxImages.length}`"
                     style="display:none;"></div>
            </div>
        </div>
    </div>

    </div>

    <x-ui.card>
        <x-slot:title>
            Sessions
            <span style="color: var(--color-text-muted); font-weight: 400; font-size: 0.8125rem; margin-left: 0.25rem;">{{ $recentSessions->total() }}</span>
            @if($from || $to)
                <span style="color: var(--color-text-muted); font-weight: 400; font-size: 0.875rem;">
                    {{ $from ? \Carbon\Carbon::parse($from)->format('d M Y, H:i') : '…' }}
                    –
                    {{ $to ? \Carbon\Carbon::parse($to)->format('d M Y, H:i') : '…' }}
                </span>
            @endif
        </x-slot:title>

        <div class="mb-4">
            <form method="GET" action="{{ route('playstation.show', $game) }}" class="flex items-center gap-2 flex-wrap">
                <input
                    type="datetime-local"
                    name="from"
                    value="{{ $from }}"
                    class="form-input"
                    style="width: 14rem;"
                >
                <span class="text-sm" style="color: var(--color-text-muted)">–</span>
                <input
                    type="datetime-local"
                    name="to"
                    value="{{ $to }}"
                    class="form-input"
                    style="width: 14rem;"
                >
                <button type="submit" class="btn btn--secondary btn--sm">Filter</button>
                @if($from || $to)
                    <a href="{{ route('playstation.show', $game) }}" class="btn btn--secondary btn--sm">Clear</a>
                @endif
            </form>

            @if($periodMinutes !== null)
                @php
                    $periodH = intdiv($periodMinutes, 60);
                    $periodM = $periodMinutes % 60;
                    $periodSessions = $recentSessions->total();
                @endphp
                <div class="mt-3 flex items-center gap-3 px-4 py-3 rounded-lg text-sm"
                     style="background: rgba(59,130,246,0.1); border: 1px solid rgba(59,130,246,0.2);">
                    <span style="color: var(--color-text-muted)">Total in period:</span>
                    <strong style="color: var(--color-text-primary); font-size: 1rem;">
                        {{ $periodH }}h{{ $periodM > 0 ? ' '.$periodM.'m' : '' }}
                    </strong>
                    <span style="color: var(--color-text-muted)">·</span>
                    <span style="color: var(--color-text-muted)">{{ $periodSessions }} {{ Str::plural('session', $periodSessions) }}</span>
                </div>
            @endif
        </div>

        @if($recentSessions->isEmpty())
            <p class="text-sm" style="color: var(--color-text-muted)">
                {{ ($from || $to) ? 'No sessions in this period.' : 'No sessions recorded yet.' }}
            </p>
        @else
            <div class="gaming-session-list">
                @foreach($recentSessions as $session)
                    <div class="gaming-session-item">
                        <span class="gaming-session-item__date">{{ $session->started_at->format('d M Y, H:i') }} – {{ $session->end_time->format('H:i') }}</span>
                        <span class="gaming-session-item__duration">
                            {{ $session->formatted_duration }}
                            @isset($sessionCaps[$session->id])
                                @php
                                    $cm  = $sessionCaps[$session->id];
                                    $ch  = intdiv($cm, 60);
                                    $cm2 = $cm % 60;
                                    $cappedStr = $ch > 0
                                        ? $ch.'h'.($cm2 > 0 ? ' '.$cm2.'m' : '')
                                        : $cm2.'m';
                                @endphp
                                <span style="color: var(--color-text-muted); font-size: 0.75rem;">({{ $cappedStr }} counted)</span>
                            @endisset
                        </span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                {{ $recentSessions->links() }}
            </div>
        @endif
    </x-ui.card>

    </div>

</x-layouts.app>
