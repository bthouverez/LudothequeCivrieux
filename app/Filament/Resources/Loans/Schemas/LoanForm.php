<?php

namespace App\Filament\Resources\Loans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class LoanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('family_id')
                    ->label(__('attributes.family_id'))
                    ->relationship('family', 'name')
                    ->searchable()
                    ->required(),
                DatePicker::make('loan_date')
                    ->label(__('attributes.loan_date'))
                    ->default(now())
                    ->required(),
                DatePicker::make('loan_date_end')
                    ->label(__('attributes.loan_date_end'))
                    ->default(now()->addDays(21))
                    ->required(),
                DatePicker::make('loan_date_effective')
                    ->label(__('attributes.loan_date_effective'))
                    ->required(),
                TextInput::make('extensions')
                    ->label(__('attributes.extensions'))
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('notes')
                    ->label(__('attributes.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
