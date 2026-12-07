@php
    $user = filament()->auth()->user();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-filament-panels::avatar.user size="lg" :user="$user" />

                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                        Bonjour {{ filament()->getUserName($user) }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Les prêts sont enregistrés à votre nom.
                    </p>
                </div>
            </div>

            @if ($this->otherUsers->isNotEmpty())
                <x-filament::dropdown placement="bottom-end">
                    <x-slot name="trigger">
                        <x-filament::button color="gray" icon="heroicon-o-arrows-right-left">
                            Changer d'utilisateur
                        </x-filament::button>
                    </x-slot>

                    <x-filament::dropdown.list>
                        @foreach ($this->otherUsers as $otherUser)
                            <x-filament::dropdown.list.item
                                wire:key="switch-{{ $otherUser->id }}"
                                wire:click="switchTo({{ $otherUser->id }})"
                                icon="heroicon-o-user"
                            >
                                {{ $otherUser->name }}
                            </x-filament::dropdown.list.item>
                        @endforeach
                    </x-filament::dropdown.list>
                </x-filament::dropdown>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
