<?php

namespace App\Filament\Resources\Copies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CopiesTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->defaultSort('barcode')
            ->columns([
                TextColumn::make('barcode')
                    ->label(__('attributes.barcode'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('game.title')
                    ->label(__('attributes.game_id'))
                    ->numeric()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('acquired_at')
                    ->label(__('attributes.acquired_at'))
                    ->date('d M Y')
                    ->sortable(),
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
            ->filters([
                //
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
