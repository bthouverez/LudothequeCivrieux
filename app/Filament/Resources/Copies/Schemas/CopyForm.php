<?php

namespace App\Filament\Resources\Copies\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CopyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('game_id')
                    ->label(__('attributes.game_id'))
                    ->relationship('game', 'title')
                    ->searchable()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('title')
                            ->label(__('attributes.title'))
                            ->required(),
                        Select::make('category_id')
                            ->label(__('attributes.category_id'))
                            ->relationship('category', 'label')
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('label')
                                    ->label(__('attributes.label'))
                                    ->required()
                                    ->unique('categories', 'label'),
                            ]),
                        TextInput::make('image_url')
                            ->label(__('attributes.image_url')),
                    ]),
                TextInput::make('barcode')
                    ->label(__('attributes.barcode'))
                    ->required(),
                DatePicker::make('acquired_at')
                    ->label(__('attributes.acquired_at')),
                Textarea::make('notes')
                    ->label(__('attributes.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
