<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LoansStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $currentLoans = Loan::where('returned_at', null)->get();
        $lateLoans = Loan::where('returned_at', null)->where('limit_at', '<', now())->get();
        return [
            Stat::make('Prêts en cours', $currentLoans->count())
                ->description(),
            Stat::make('Prêts en retard', $lateLoans->count())
                ->description($lateLoans->map->family->map->name->join(', ')),
        ];
    }
}
