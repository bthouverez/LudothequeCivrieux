<?php

namespace App\Filament\Resources\Families\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FamiliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('attributes.name'))
                    ->searchable(),
//                TextColumn::make('address')
//                    ->label(__('attributes.address'))
//                    ->searchable(),
//                TextColumn::make('postcode')
//                    ->label(__('attributes.postcode'))
//                    ->searchable(),
                TextColumn::make('city')
                    ->label(__('attributes.city'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('attributes.email'))
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('attributes.phone'))
                    ->searchable(),
                TextColumn::make('nb_children')
                    ->label(__('attributes.nb_children'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('member_since')
                    ->label(__('attributes.member_since'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('security_deposit')
                    ->label(__('attributes.security_deposit'))
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn($record
                    ) => $record->security_deposit && \Carbon\Carbon::parse($record->security_deposit)->lt(now()->subYear())
                        ? 'warning'
                        : 'success'),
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
