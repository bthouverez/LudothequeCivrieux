<x-filament-panels::page>
    @php
        $family = $this->getRecord();

        $statusClass = 'bg-sky-100 text-sky-800';
        $statusText = 'EXEMPLE';

    @endphp
    <x-filament::section>
        <div class="mb-4 w-full rounded-lg px-4 py-3 font-medium {{ $statusClass }}">
            {{ $statusText }}
        </div>

        {{ $this->content }} {{-- This will render the content of the page defined in the `content()` method, which can be removed if you want to start from scratch --}}

    </x-filament::section>
</x-filament-panels::page>
