<?php

namespace App\Filament\Resources\Copies\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CopyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('game_id')
                    ->label(__('attributes.game_id'))
                    ->required()
                    ->numeric(),
                TextInput::make('barcode')
                    ->label(__('attributes.barcode'))
                    ->required(),
                DateTimePicker::make('acquired_at')
                    ->label(__('attributes.acquired_at')),
                Textarea::make('notes')
                    ->label(__('attributes.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
