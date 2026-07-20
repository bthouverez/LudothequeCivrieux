<?php

namespace App\Filament\Resources\Games\Schemas;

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
                    ->label(__('attributes.title'))
                    ->required(),
                TextInput::make('category_id')
                    ->label(__('attributes.category_id'))
                    ->numeric(),
                TextInput::make('description')
                    ->label(__('attributes.description')),
                Textarea::make('notes')
                    ->label(__('attributes.notes'))
                    ->columnSpanFull(),
                FileUpload::make('image_url')
                    ->label(__('attributes.image_url'))
                    ->image(),
            ]);
    }
}
