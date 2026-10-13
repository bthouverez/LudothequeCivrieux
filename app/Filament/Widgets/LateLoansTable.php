<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LateLoansTable extends TableWidget
{
    protected static ?string $heading = 'Prêts en retard';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn(): Builder => Loan::query()
                ->whereNull('returned_at')
                ->where('limit_at', '<', now()))
            ->columns([
                TextColumn::make('family.name')
                    ->label(__('attributes.family_id')),
                TextColumn::make('limit_at')
                    ->label(__('attributes.limit_at'))
                    ->date('d M Y')
                    ->color('danger'),
                TextColumn::make('late_days')
                    ->label('Retard')
                    ->state(fn(Loan $record): int => -now()->diffInDays($record->limit_at))
                    ->suffix(' jours')
                    ->color('danger'),
                TextColumn::make('last_reminder_sent_at')
                    ->label('Dernier mail de relance')
                    ->dateTime('d M Y à H:i')
                    ->placeholder('Jamais envoyé'),
                TextColumn::make('last_reminder_ago')
                    ->label('Depuis')
                    ->state(fn(Loan $record) => $record->last_reminder_sent_at)
                    ->since()
                    ->placeholder('-'),
            ])
            ->emptyStateHeading('Aucun prêt en retard')
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                Action::make('send_overdue_reminder')
                    ->label('Relancer')
                    ->icon('heroicon-o-envelope')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn(Loan $record): string => filled($record->family?->email)
                        ? __('Un email sera envoyé à :email.', ['email' => $record->family->email])
                        : __('Cette famille n\'a pas d\'adresse email renseignée.'))
                    ->disabled(fn(Loan $record): bool => blank($record->family?->email))
                    ->action(function (Loan $record): void {
                        $record->sendOverdueReminderEmail();

                        Notification::make()
                            ->title('Mail de relance envoyé')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //
                ]),
            ]);
    }
}
