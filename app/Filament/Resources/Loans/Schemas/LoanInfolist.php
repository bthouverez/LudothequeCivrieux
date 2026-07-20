<?php

namespace App\Filament\Resources\Loans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Filament\Actions\Action;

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
                    ->date('d M Y')
                    ->placeholder('-')
                    ->visible(fn($record) => filled($record->returned_at)),

                Actions::make([
                    Action::make('extend_loan')
                        ->label(__('Prolonger le prêt'))
                        ->icon('heroicon-o-calendar-days')
                        ->color('warning')
                        ->button()
                        ->requiresConfirmation()
                        ->modalDescription(fn($record): string => __('Nouvelle date de rendu : :date', [
                            'date' => \Illuminate\Support\Carbon::parse($record->limit_at)->addDays(21)->format('d/m/Y'),
                        ]))
                        ->action(function ($record): void {
                            $record->update([
                                'extensions' => ((int) $record->extensions) + 1,
                                'limit_at' => \Illuminate\Support\Carbon::parse($record->limit_at)->addDays(21),
                            ]);
                        }),

                    Action::make('mark_as_returned')
                        ->label(__('Marquer comme rendu'))
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->button()
                        ->requiresConfirmation()
                        ->action(fn($record) => $record->update(['returned_at' => now()])),
                ])
                    ->visible(fn($record) => blank($record->returned_at)),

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
