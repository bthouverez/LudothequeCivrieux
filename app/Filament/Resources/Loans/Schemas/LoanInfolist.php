<?php

namespace App\Filament\Resources\Loans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LoanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('family.name')
                    ->label(__('attributes.family_name'))
                    ->numeric(),
                TextEntry::make('started_at')
                    ->label(__('attributes.started_at'))
                    ->date('d M Y'),
                TextEntry::make('limit_at')
                    ->label(__('attributes.limit_at'))
                    ->date('d M Y'),
                TextEntry::make('returned_at')
                    ->label(__('attributes.returned_at'))
                    ->date('d M Y'),
                TextEntry::make('extensions')
                    ->label(__('attributes.extensions'))
                    ->numeric(),
                TextEntry::make('notes')
                    ->label(__('attributes.notes'))
                    ->placeholder('-')
                    ->columnSpanFull(),
//                TextEntry::make('created_at')
//                    ->dateTime()
//                    ->placeholder('-'),
//                TextEntry::make('updated_at')
//                    ->dateTime()
//                    ->placeholder('-'),
            ]);
    }
}
