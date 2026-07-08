<?php

namespace App\Filament\Resources\Games\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class GameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                TextInput::make('description'),
                TextInput::make('barcode')
                    ->required(),
                DateTimePicker::make('acquired_at'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                FileUpload::make('image_url')
                    ->image(),
            ]);
    }
}
