<x-filament-panels::page.simple>
    @if ($this->users->isEmpty())
        <p class="text-center text-sm text-gray-500 dark:text-gray-400">
            Aucun utilisateur n'est enregistré.
        </p>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($this->users as $user)
                <button
                    type="button"
                    wire:key="user-{{ $user->id }}"
                    wire:click="select({{ $user->id }})"
                    class="flex items-center gap-3 rounded-xl p-4 text-left shadow-sm ring-1 ring-gray-950/10 transition hover:bg-gray-50 hover:ring-primary-500 dark:ring-white/20 dark:hover:bg-white/5"
                >
                    <x-filament-panels::avatar.user size="lg" :user="$user" />

                    <span class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ $user->name }}
                    </span>
                </button>
            @endforeach
        </div>
    @endif
</x-filament-panels::page.simple>
