<x-filament-panels::page>
    <div
        x-data="{
            buffer: '',
            lastTime: 0,
            handleKeydown(e) {
                const isBarcodeInput = e.target && e.target.id === 'barcode';

                if (e.key === 'Enter') {
                    if (isBarcodeInput) {
                        e.preventDefault();
                        this.buffer = '';
                        $wire.call('search');
                        return;
                    }

                    const code = this.buffer.trim();
                    this.buffer = '';

                    if (code.length > 0 && /^(LUDO-)?\d{1,4}$/i.test(code)) {
                        e.preventDefault();
                        $wire.call('scan', code);
                    }

                    return;
                }

                if (isBarcodeInput) {
                    // Manual typing in the visible field is handled natively
                    // by wire:model, don't also feed it into the buffer.
                    this.buffer = '';
                    return;
                }

                const now = Date.now();
                if (now - this.lastTime > 75) {
                    // Gap too long to be a scanner: this is a fresh sequence.
                    this.buffer = '';
                }
                this.lastTime = now;

                if (e.key.length === 1) {
                    this.buffer += e.key;
                }
            },
        }"
        x-on:keydown.window="handleKeydown"
        class="space-y-6"
    >
        <x-filament::section>
            <div class="flex flex-col gap-2">
                <label for="barcode" class="text-sm font-medium text-gray-950 dark:text-white">
                    Code-barre de l'exemplaire
                </label>

                <div class="relative">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="text"
                            id="barcode"
                            wire:model.live.debounce.300ms="barcode"
                            placeholder="0526"
                            autofocus
                            autocomplete="off"
                        />

                        <x-slot name="suffix">
                            <div class="flex items-center gap-1">
                                @if (filled($barcode))
                                    <button
                                        type="button"
                                        wire:click="clearSearch"
                                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                    >
                                        <x-heroicon-m-x-mark class="h-5 w-5"/>
                                    </button>
                                @endif

                                <x-heroicon-o-qr-code class="h-5 w-5 text-gray-400"/>
                            </div>
                        </x-slot>
                    </x-filament::input.wrapper>
                </div>

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Saisissez les 4 chiffres du code (ex : 0526) ou scannez avec la douchette.
                </p>
            </div>
        </x-filament::section>

        <div class="flex gap-4 mt-4">
            <div class="flex-1">
                @if ($searched)
                    @if ($copy)
                        @php($activeLoan = $copy->activeLoan())
                        @php($isOverdue = $activeLoan && now()->greaterThan(\Illuminate\Support\Carbon::parse($activeLoan->limit_at)))

                        <x-filament::section
                            :heading="$copy->game?->title ?? 'Jeu inconnu'"
                            :description="'Exemplaire '.$copy->barcode"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Statut</p>
                                    @if ($activeLoan)
                                        <x-filament::badge :color="$isOverdue ? 'danger' : 'warning'">
                                            {{ $isOverdue ? 'Emprunté - en retard' : 'Actuellement emprunté' }}
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="success">Disponible</x-filament::badge>
                                    @endif
                                </div>
                            </div>

                            @if ($activeLoan)
                                <div class="mt-4 space-y-4 pt-4 ">
                                    <div>
                                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Emprunté par</p>
                                        <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $activeLoan->family?->name }}</p>

                                        @if ($isOverdue)
                                            <p class="text-sm font-medium text-danger-600 dark:text-danger-400">
                                                En retard depuis
                                                le {{ \Illuminate\Support\Carbon::parse($activeLoan->limit_at)->format('d/m/Y') }}
                                                ({{ \Illuminate\Support\Carbon::parse($activeLoan->limit_at)->diffInDays(now()) }}
                                                jour(s))
                                            </p>
                                        @else
                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                À rendre avant
                                                le {{ \Illuminate\Support\Carbon::parse($activeLoan->limit_at)->format('d/m/Y') }}
                                            </p>
                                        @endif
                                    </div>

                                    <div>
                                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Jeux de ce prêt</p>
                                        <ul class="mt-1 list-inside list-disc text-sm text-gray-950 dark:text-white">
                                            @foreach ($activeLoan->copies as $loanCopy)
                                                <li>
                                                    {{ $loanCopy->game?->title ?? 'Jeu inconnu' }}
                                                    <span
                                                        class="text-gray-500 dark:text-gray-400">({{ $loanCopy->barcode }})</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    {{ $this->markCurrentLoanAsReturnedAction }}
                                </div>
                            @elseif ($this->isCopyInCart())
                                <div class="mt-4 border-t border-gray-200 pt-4 dark:border-white/10">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Déjà dans le panier.</p>
                                </div>
                            @else
                                <div class="mt-4 pt-4">
                                    <x-filament::button
                                        color="primary"
                                        icon="heroicon-o-shopping-cart"
                                        wire:click="addToCart"
                                    >
                                        Ajouter au panier
                                    </x-filament::button>
                                </div>
                            @endif
                        </x-filament::section>
                    @else
                        <x-filament::section>
                            <p class="text-gray-500 dark:text-gray-400">
                                Aucun exemplaire trouvé pour le code <strong>{{ $resolvedBarcode }}</strong>.
                            </p>
                        </x-filament::section>
                    @endif
                @endif
            </div>
           <x-filament::section class="" heading="Panier" {{-- description="Jeux à emprunter" --}}>
                @php($cartCopies = $this->cartCopies())

                @if ($cartCopies->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Panier vide
                    </p>
                @else
                    <ul class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($cartCopies as $cartCopy)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <div>
                                    <p class="text-sm font-medium text-gray-950 dark:text-white">
                                        {{ $cartCopy->game?->title ?? 'Jeu inconnu' }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $cartCopy->barcode }}</p>
                                </div>

                                <button
                                    type="button"
                                    wire:click="removeFromCart({{ $cartCopy->id }})"
                                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                >
                                    <x-heroicon-m-x-mark class="h-5 w-5"/>
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    <div
                        class="mt-4 flex flex-col gap-4 border-t border-gray-200 pt-4 dark:border-white/10 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex flex-col gap-2 sm:w-72">
                            <label for="selectedFamilyId" class="text-sm font-medium text-gray-950 dark:text-white">
                                Famille
                            </label>

                            <x-filament::input.wrapper>
                                <x-filament::input.select id="selectedFamilyId" wire:model.live="selectedFamilyId">
                                    <option value="">Choisir une famille&hellip;</option>
                                    @foreach ($this->families() as $family)
                                        <option value="{{ $family->id }}">{{ $family->name }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>

                            @if ($quotaInfo = $this->selectedFamilyQuota())
                                <x-filament::badge :color="$quotaInfo['projected'] > $quotaInfo['quota'] ? 'danger' : 'gray'">
                                    {{ $quotaInfo['projected'] }} / {{ $quotaInfo['quota'] }} jeux (quota : nb
                                    enfants + 1)
                                </x-filament::badge>
                            @endif
                        </div>

                        <div class="flex gap-2">
                            <x-filament::button color="gray" wire:click="clearCart">
                                Vider le panier
                            </x-filament::button>

                            <x-filament::button color="success" icon="heroicon-o-check" wire:click="validateLoan">
                                Valider le prêt
                            </x-filament::button>
                        </div>
                    </div>
                @endif
            </x-filament::section>
        </div>




    </div>
</x-filament-panels::page>
<x-filament-actions::modals />
