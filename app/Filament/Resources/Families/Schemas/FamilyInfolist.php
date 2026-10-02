<?php

namespace App\Filament\Resources\Families\Schemas;

use App\Filament\Resources\Loans\LoanResource;
use App\Models\Family;
use App\Models\Loan;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;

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

                Section::make('Prêt en cours')
                    ->icon('heroicon-o-clock')
                    ->visible(fn (Family $record): bool => $record->activeLoans()->exists())
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('activeLoans')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Jeux'),
                                TableColumn::make(__('attributes.started_at')),
                                TableColumn::make(__('attributes.limit_at')),
                            ])
                            ->schema([
                                TextEntry::make('copies_count')
                                    ->label('Jeux')
                                    ->state(fn (Loan $record): string => self::formatCopiesCount($record))
                                    ->color('info')
                                    ->weight(FontWeight::SemiBold)
                                    ->icon('heroicon-o-arrow-top-right-on-square')
                                    ->iconPosition(IconPosition::After)
                                    ->url(fn (Loan $record): string => LoanResource::getUrl('view', ['record' => $record])),
                                TextEntry::make('started_at')
                                    ->date('d M Y'),
                                TextEntry::make('limit_at')
                                    ->date('d M Y')
                                    ->color(fn (Loan $record): string => now()->greaterThan($record->limit_at) ? 'danger' : 'gray'),
                            ]),
                    ]),

                Section::make('Historique des prêts passés')
                    ->icon('heroicon-o-archive-box')
                    ->visible(fn (Family $record): bool => $record->pastLoans()->exists())
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('pastLoans')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Jeux'),
                                TableColumn::make(__('attributes.started_at')),
                                TableColumn::make(__('attributes.returned_at')),
                            ])
                            ->schema([
                                TextEntry::make('copies_count')
                                    ->label('Jeux')
                                    ->state(fn (Loan $record): string => self::formatCopiesCount($record))
                                    ->color('info')
                                    ->weight(FontWeight::SemiBold)
                                    ->icon('heroicon-o-arrow-top-right-on-square')
                                    ->iconPosition(IconPosition::After)
                                    ->url(fn (Loan $record): string => LoanResource::getUrl('view', ['record' => $record])),
                                TextEntry::make('started_at')
                                    ->date('d M Y'),
                                TextEntry::make('returned_at')
                                    ->date('d M Y')
                                    ->color(fn (Loan $record): string => $record->returned_at > $record->limit_at ? 'warning' : 'gray'),
                            ]),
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

    private static function formatCopiesCount(Loan $loan): string
    {
        $count = $loan->copies->count();

        return $count.' '.($count === 1 ? 'jeu' : 'jeux');
    }
}
