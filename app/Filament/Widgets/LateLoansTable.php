<?php

namespace App\Filament\Widgets;

use App\Models\Loan;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LateLoansTable extends TableWidget
{
    protected static ?string $heading = 'Prêts en retard';
    protected static ?int $sort = 2;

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
                //
            ])
            ->emptyStateHeading('Aucun prêt en retard')
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    //
                ]),
            ]);
    }
}
