<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\LoanResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLoan extends ViewRecord
{
    protected static string $resource = LoanResource::class;
    protected string $view = 'loans.show';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
