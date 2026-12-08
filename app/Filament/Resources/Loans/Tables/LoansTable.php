<?php

namespace App\Filament\Resources\Loans\Tables;

use App\Models\Loan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('family.name')
                    ->label(__('attributes.family_name'))
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('attributes.user_id'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('started_at')
                    ->label(__('attributes.started_at'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('limit_at')
                    ->label(__('attributes.limit_at'))
                    ->date('d M Y')
                    ->color(fn(Loan $loan
                    ): string => is_null($loan->returned_at) && now()->greaterThan($loan->limit_at) ? 'danger' : '')
                    ->sortable(),
                TextColumn::make('returned_at')
                    ->label(__('attributes.returned_at'))
                    ->date('d M Y')
                    ->color(fn(Loan $loan
                    ): string => $loan->returned_at && $loan->returned_at < $loan->limit_at ? 'success' : 'warning')
                    ->sortable(),
//                TextColumn::make('extensions')
//                    ->label(__('attributes.extensions'))
//                    ->numeric()
//                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('attributes.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('attributes.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('started_at', 'desc')
            ->filters([
                Filter::make('ongoing')
                    ->label('En cours')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNull('returned_at')),
                Filter::make('late')
                    ->label('En retard')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNull('returned_at')
                        ->where('limit_at', '<', now())),
            ])
            ->recordActions([
//                ViewAction::make(),
//                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
