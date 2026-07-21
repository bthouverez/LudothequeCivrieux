<?php

namespace App\Filament\Resources\Families\Schemas;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;

class FamilyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label(__('attributes.name')),
                TextEntry::make('address')
                    ->label(__('attributes.address'))
                    ->placeholder('-'),
                TextEntry::make('postcode')
                    ->label(__('attributes.postcode'))
                    ->placeholder('-'),
                TextEntry::make('city')
                    ->label(__('attributes.city'))
                    ->placeholder('-'),
                TextEntry::make('email')
                    ->label(__('attributes.email'))
                    ->placeholder('-'),
                TextEntry::make('phone')
                    ->label(__('attributes.phone'))
                    ->placeholder('-'),
                TextEntry::make('nb_children')
                    ->label(__('attributes.nb_children'))
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('member_since')
                    ->label(__('attributes.member_since'))
                    ->date('d M Y')
                    ->placeholder('-'),
                TextEntry::make('security_deposit')
                    ->label(__('attributes.security_deposit'))
                    ->date('d M Y')
                    ->color(fn($record
                    ) => $record->security_deposit && \Carbon\Carbon::parse($record->security_deposit)->lt(now()->subYear())
                        ? 'warning'
                        : 'success')
                    ->placeholder('-'),

                Actions::make([
                    Action::make('renew_security_deposit')
                        ->label(__('Renouveler le chèque de caution'))
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->button()
                        ->requiresConfirmation()
                        ->action(fn($record) => $record->update(['security_deposit' => now()])),
                ])
                    ->visible(fn($record
                    ) => blank($record->security_deposit) || \Carbon\Carbon::parse($record->security_deposit)->lt(now()->subYear())),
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
