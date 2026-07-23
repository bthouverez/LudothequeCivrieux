<x-filament-panels::page>
    @php
        $loan = $this->getRecord();
        $startedAt = $loan->started_at ? \Illuminate\Support\Carbon::parse($loan->started_at)->startOfDay() : null;
        $limitAt = $loan->limit_at ? \Illuminate\Support\Carbon::parse($loan->limit_at)->startOfDay() : null;
        $returnedAt = $loan->returned_at ? \Illuminate\Support\Carbon::parse($loan->returned_at)->startOfDay() : null;
        $today = now()->startOfDay();

        $statusClass = 'bg-sky-100 text-sky-800';
        $statusText = 'Date limite non atteinte';

        if ($limitAt) {
            if ($returnedAt) {
                if ($returnedAt->gt($limitAt)) {
                    $lateDays = $limitAt->diffInDays($returnedAt);
                    $statusClass = 'bg-red-100 text-red-800';
                    $statusText = 'Rendu avec ' . $lateDays . ' jour(s) de retard';
                } else {
                    $statusClass = 'bg-green-100 text-green-800';
                    $statusText = 'Rendu dans les temps';
                }
            } else {
                if ($today->gt($limitAt)) {
                    $lateDays = $limitAt->diffInDays($today);
                    $statusClass = 'bg-red-100 text-red-800';
                    $statusText = 'En retard de ' . $lateDays . ' jour(s)';
                }
            }
        }
    @endphp
    <x-filament::section>
        <div class="mb-4 w-full rounded-lg px-4 py-3 font-medium {{ $statusClass }}">
            {{ $statusText }}
        </div>

        {{ $this->content }} {{-- This will render the content of the page defined in the `content()` method, which can be removed if you want to start from scratch --}}

        <table class="min-w-full divide-y divide-gray-200">
            <thead>
            <tr>
                <th class="px-4 py-2 text-left">Image</th>
                <th class="px-4 py-2 text-left">Jeu</th>
                <th class="px-4 py-2 text-left">Code-barre</th>
            </tr>
            </thead>
            <tbody>
            @foreach($loan->copies as $copy)
                <tr>
                    <td class="px-4 py-2">
                        @if($copy->game->image_url)
                            <img src="{{ $copy->game->image_url }}" alt="{{ $copy->game->title }}"
                                 class="h-12 w-12 object-cover rounded">
                        @else
                            <span>\-</span>
                        @endif
                    </td>
                    <td class="px-4 py-2">{{ $copy->game->title }}</td>
                    <td class="px-4 py-2">{{ $copy->barcode }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </x-filament-section>

</x-filament-panels::page>
