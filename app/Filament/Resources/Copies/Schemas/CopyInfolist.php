<?php

namespace App\Filament\Resources\Copies\Schemas;

use App\Filament\Resources\Families\FamilyResource;
use App\Models\Copy;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;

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
                Section::make('Prêt en cours')
                    ->icon('heroicon-o-clock')
                    ->visible(fn (Copy $record): bool => $record->activeLoan() !== null)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('borrower')
                            ->label('Emprunté par')
                            ->state(fn (Copy $record): ?string => $record->activeLoan()?->family?->name)
                            ->color('info')
                            ->weight(FontWeight::SemiBold)
                            ->icon('heroicon-o-arrow-top-right-on-square')
                            ->iconPosition(IconPosition::After)
                            ->url(fn (Copy $record): ?string => $record->activeLoan()?->family
                                ? FamilyResource::getUrl('view', ['record' => $record->activeLoan()->family])
                                : null),
                        TextEntry::make('loan_started_at')
                            ->label(__('attributes.started_at'))
                            ->state(fn (Copy $record) => $record->activeLoan()?->started_at)
                            ->date('d M Y'),
                        TextEntry::make('loan_limit_at')
                            ->label(__('attributes.limit_at'))
                            ->state(fn (Copy $record) => $record->activeLoan()?->limit_at)
                            ->date('d M Y')
                            ->color(fn (Copy $record): string => now()->greaterThan($record->activeLoan()?->limit_at) ? 'danger' : 'gray'),
                    ]),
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
