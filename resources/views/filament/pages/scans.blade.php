<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <div class="flex flex-col gap-2">
                <label for="barcode" class="text-sm font-medium text-gray-950 dark:text-white">
                    Code-barres de l'exemplaire
                </label>

                <div class="relative">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="text"
                            id="barcode"
                            wire:model.live.debounce.300ms="barcode"
                            placeholder="LUDO-0526"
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
                                        <x-heroicon-m-x-mark class="h-5 w-5" />
                                    </button>
                                @endif

                                <x-heroicon-o-qr-code class="h-5 w-5 text-gray-400" />
                            </div>
                        </x-slot>
                    </x-filament::input.wrapper>
                </div>

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Saisissez le code manuellement, ou scannez-le directement avec la douchette.
                </p>
            </div>
        </x-filament::section>

        @if ($searched)
            @if ($copy)
                <x-filament::section
                    :heading="$copy->game?->title ?? 'Jeu inconnu'"
                    :description="'Exemplaire '.$copy->barcode"
                >
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Acquis le</p>
                            <p>{{ $copy->acquired_at?->format('d/m/Y') ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Statut</p>
                            @if ($copy->loans->isNotEmpty())
                                <x-filament::badge color="danger">Actuellement emprunté</x-filament::badge>
                            @else
                                <x-filament::badge color="success">Disponible</x-filament::badge>
                            @endif
                        </div>
                    </div>

                    @if ($copy->loans->isNotEmpty())
                        @php($loan = $copy->loans->first())
                        <div class="mt-4 border-t border-gray-200 pt-4 dark:border-white/10">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Emprunté par</p>
                            <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $loan->family?->name }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Depuis le {{ \Illuminate\Support\Carbon::parse($loan->started_at)->format('d/m/Y') }}
                                &middot;
                                à rendre avant le {{ \Illuminate\Support\Carbon::parse($loan->limit_at)->format('d/m/Y') }}
                            </p>
                        </div>
                    @endif
                </x-filament::section>
            @else
                <x-filament::section>
                    <p class="text-gray-500 dark:text-gray-400">
                        Aucun exemplaire trouvé pour le code <strong>{{ $barcode }}</strong>.
                    </p>
                </x-filament::section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
