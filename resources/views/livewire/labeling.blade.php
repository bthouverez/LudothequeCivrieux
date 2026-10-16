<div
    class="mx-auto max-w-3xl space-y-6 p-4 sm:p-8"
    x-data="{
        buffer: '',
        lastTime: 0,
        onKey(e) {
            if (e.key === 'Enter') {
                const code = this.buffer.trim();
                this.buffer = '';

                if (/^LUDO-\d{4,6}$/i.test(code)) {
                    e.preventDefault();
                    e.stopPropagation();
                    $wire.scan(code);
                }

                return;
            }

            const now = Date.now();
            if (now - this.lastTime > 75) {
                this.buffer = '';
            }
            this.lastTime = now;

            if (e.key.length === 1) {
                this.buffer += e.key;
            }
        },
    }"
    x-on:keydown.window.capture="onKey($event)"
    x-on:focus-barcode.window="$nextTick(() => $refs.barcode?.focus())"
    x-on:focus-search.window="$nextTick(() => $refs.search?.focus())"
    x-on:focus-new-title.window="$nextTick(() => $refs.newTitle?.focus())"
>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Étiquetage des jeux</h1>
            <p class="text-sm text-slate-500">Scannez une étiquette, puis choisissez le jeu correspondant.</p>
        </div>
        <p class="text-right text-sm text-slate-600">
            <span class="font-semibold">{{ $this->copiesCount }}</span> exemplaires enregistrés<br>
            <span class="font-semibold">{{ $this->gamesWithoutCopyCount }}</span> jeux du catalogue sans exemplaire
        </p>
    </header>

    @if ($message)
        <div @class([
            'rounded-lg border px-4 py-3 text-sm font-medium',
            'border-emerald-300 bg-emerald-50 text-emerald-800' => $messageType === 'success',
            'border-red-300 bg-red-50 text-red-800' => $messageType === 'error',
        ])>
            {{ $message }}
        </div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        @if (! $barcode)
            <div class="rounded-lg border-2 border-dashed border-slate-300 p-8 text-center">
                <p class="text-lg font-semibold text-slate-700">En attente d'un scan…</p>
                <p class="mt-1 text-sm text-slate-500">Scannez l'étiquette collée sur la boîte, ou saisissez son numéro.</p>
            </div>

            <form wire:submit="submitBarcode" class="mt-4 flex gap-2">
                <input
                    type="text"
                    x-ref="barcode"
                    wire:model="barcodeInput"
                    placeholder="0526 ou LUDO-0526"
                    autocomplete="off"
                    autofocus
                    class="w-full rounded-lg border border-slate-300 px-4 py-2 text-lg focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
                >
                <button type="submit" class="rounded-lg bg-slate-800 px-5 py-2 font-semibold text-white hover:bg-slate-700">
                    Valider
                </button>
            </form>
        @else
            <div class="flex items-center justify-between gap-4">
                <p class="text-3xl font-bold tracking-wide">{{ $barcode }}</p>
                <button type="button" wire:click="cancelEntry" class="text-sm text-slate-500 underline hover:text-slate-800">
                    Fermer
                </button>
            </div>

            @if ($this->existingCopy && ! $changingGame)
                <div class="mt-4 rounded-lg bg-amber-50 p-4 ring-1 ring-amber-200">
                    <p class="text-sm text-amber-800">Cette étiquette est déjà enregistrée pour :</p>
                    <p class="mt-1 text-xl font-semibold">{{ $this->existingCopy->game?->title ?? 'Jeu inconnu' }}</p>
                    @if ($this->existingCopy->game?->category)
                        <p class="text-sm text-slate-500">{{ $this->existingCopy->game->category->label }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" wire:click="changeGame" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                            Changer de jeu
                        </button>
                        @if ($this->existingCopy->removable)
                            <button
                                type="button"
                                wire:click="removeCopy({{ $this->existingCopy->id }})"
                                wire:confirm="Annuler l'enregistrement de {{ $barcode }} ?"
                                class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                            >
                                Annuler l'enregistrement
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($creatingGame)
                <form wire:submit="createGame" class="mt-4 space-y-4">
                    <p class="text-sm font-semibold text-slate-700">Nouveau jeu</p>

                    <div>
                        <label class="text-sm font-medium" for="newTitle">Titre</label>
                        <input
                            id="newTitle"
                            type="text"
                            x-ref="newTitle"
                            wire:model="newTitle"
                            autocomplete="off"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
                        >
                        @error('newTitle') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium" for="newCategoryId">Catégorie</label>
                        <select
                            id="newCategoryId"
                            wire:model="newCategoryId"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-4 py-2 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
                        >
                            <option value="">Sans catégorie</option>
                            @foreach ($this->categories as $category)
                                <option value="{{ $category->id }}">{{ $category->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-500">
                            Créer et associer
                        </button>
                        <button type="button" wire:click="$set('creatingGame', false)" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                            Retour à la recherche
                        </button>
                    </div>
                </form>
            @else
                <div class="mt-4">
                    <label class="text-sm font-medium" for="search">Quel jeu ?</label>
                    <input
                        id="search"
                        type="search"
                        x-ref="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Tapez quelques lettres du titre…"
                        autocomplete="off"
                        autofocus
                        class="mt-1 w-full rounded-lg border border-slate-300 px-4 py-3 text-lg focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
                    >
                </div>

                @if (filled(trim($search)))
                    <ul class="mt-3 divide-y divide-slate-100 overflow-hidden rounded-lg ring-1 ring-slate-200">
                        @forelse ($this->results as $game)
                            <li wire:key="game-{{ $game['id'] }}">
                                <button
                                    type="button"
                                    wire:click="register({{ $game['id'] }})"
                                    class="flex w-full items-center justify-between gap-3 px-4 py-3 text-left hover:bg-amber-50"
                                >
                                    <span>
                                        <span class="font-semibold">{{ $game['title'] }}</span>
                                        @if ($game['category'])
                                            <span class="ml-2 text-sm text-slate-500">{{ $game['category'] }}</span>
                                        @endif
                                    </span>
                                    @if ($game['copies'] > 0)
                                        <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">
                                            {{ $game['copies'] }} {{ $game['copies'] > 1 ? 'exemplaires' : 'exemplaire' }}
                                        </span>
                                    @endif
                                </button>
                            </li>
                        @empty
                            <li class="px-4 py-3 text-sm text-slate-500">Aucun jeu trouvé pour « {{ $search }} ».</li>
                        @endforelse
                    </ul>
                @endif

                <button type="button" wire:click="startCreatingGame" class="mt-4 text-sm font-medium text-amber-700 underline hover:text-amber-900">
                    Le jeu n'est pas dans la liste : en créer un nouveau
                </button>
            @endif
        @endif
    </section>

    @if ($this->recentCopies->isNotEmpty())
        <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Derniers enregistrés</h2>
            <ul class="divide-y divide-slate-100">
                @foreach ($this->recentCopies as $copy)
                    <li wire:key="recent-{{ $copy->id }}" class="flex items-center justify-between gap-3 py-2">
                        <span>
                            <span class="font-mono text-sm text-slate-500">{{ $copy->barcode }}</span>
                            <span class="ml-2 font-medium">{{ $copy->game?->title ?? 'Jeu inconnu' }}</span>
                        </span>
                        @if ($copy->removable)
                            <button
                                type="button"
                                wire:click="removeCopy({{ $copy->id }})"
                                wire:confirm="Annuler l'enregistrement de {{ $copy->barcode }} ?"
                                class="shrink-0 text-sm text-red-600 underline hover:text-red-800"
                            >
                                Annuler
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
