<?php

namespace App\Filament\Resources\Games\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class GameInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('title')
                    ->label(__('attributes.title')),
                TextEntry::make('category_id')
                    ->label(__('attributes.category_id'))
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('description')
                    ->label(__('attributes.description'))
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->label(__('attributes.notes'))
                    ->placeholder('-')
                    ->columnSpanFull(),
                ImageEntry::make('image_url')
                    ->label(__('attributes.image_url'))
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label(__('attributes.created_at'))
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->label(__('attributes.updated_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
