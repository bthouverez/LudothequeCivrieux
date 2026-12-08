<?php

namespace App\Filament\Resources\Loans\Schemas;

use App\Filament\Resources\Families\FamilyResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;

class LoanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('family.name')
                    ->label(__('attributes.family_name'))
                    ->color('info')
                    ->weight(FontWeight::SemiBold)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->iconPosition(IconPosition::After)
                    ->url(fn ($record): ?string => $record->family
                        ? FamilyResource::getUrl('view', ['record' => $record->family])
                        : null),
                TextEntry::make('user.name')
                    ->label(__('attributes.user_id'))
                    ->placeholder(__('attributes.user_unknown')),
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
                TextEntry::make('last_reminder_sent_at')
                    ->label('Dernier mail de relance')
                    ->dateTime('d M Y à H:i')
                    ->placeholder('Jamais envoyé')
                    ->visible(fn($record): bool => $record->isOverdue()),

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

                    Action::make('send_overdue_reminder')
                        ->label('Envoyer un mail de relance')
                        ->icon('heroicon-o-envelope')
                        ->color('danger')
                        ->button()
                        ->visible(fn($record): bool => $record->isOverdue())
                        ->requiresConfirmation()
                        ->modalDescription(fn($record): string => filled($record->family?->email)
                            ? __('Un email sera envoyé à :email.', ['email' => $record->family->email])
                            : __('Cette famille n\'a pas d\'adresse email renseignée.'))
                        ->disabled(fn($record): bool => blank($record->family?->email))
                        ->action(function ($record): void {
                            $record->sendOverdueReminderEmail();

                            Notification::make()
                                ->title('Mail de relance envoyé')
                                ->success()
                                ->send();
                        }),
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
