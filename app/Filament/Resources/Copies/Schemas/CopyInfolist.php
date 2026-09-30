<?php

namespace App\Filament\Resources\Copies\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CopyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageEntry::make('game.image_url')
                    ->label(__('attributes.image_url')),
                TextEntry::make('game.title')
                    ->label(__('attributes.game_id'))
                    ->numeric(),
                TextEntry::make('barcode')
                    ->label(__('attributes.barcode')),
                TextEntry::make('acquired_at')
                    ->label(__('attributes.acquired_at'))
                    ->date('d M Y')
                    ->placeholder('-'),
                TextEntry::make('purchase_price')
                    ->label(__('attributes.purchase_price'))
                    ->money('EUR')
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->label(__('attributes.notes'))
                    ->placeholder('-')
                    ->columnSpanFull(),
//                TextEntry::make('created_at')
//                    ->label(__('attributes.created_at'))
//                    ->dateTime()
//                    ->placeholder('-'),
//                TextEntry::make('updated_at')
//                    ->label(__('attributes.updated_at'))
//                    ->dateTime()
//                    ->placeholder('-'),
            ]);
    }
}
