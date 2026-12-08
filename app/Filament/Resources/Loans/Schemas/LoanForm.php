<?php

namespace App\Filament\Resources\Loans\Schemas;

use Filament\Facades\Filament;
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
                // Defaults to whoever is logged in; only applied when creating.
                Select::make('user_id')
                    ->label(__('attributes.user_id'))
                    ->relationship('user', 'name')
                    ->default(fn () => Filament::auth()->id())
                    ->placeholder(__('attributes.user_unknown')),
                DatePicker::make('started_at')
                    ->label(__('attributes.started_at'))
                    ->default(now())
                    ->required(),
                DatePicker::make('limit_at')
                    ->label(__('attributes.limit_at'))
                    ->default(now()->addDays(21))
                    ->required(),
                DatePicker::make('returned_at')
                    ->label(__('attributes.returned_at')),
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
