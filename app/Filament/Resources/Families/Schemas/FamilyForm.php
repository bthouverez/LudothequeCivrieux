<?php

namespace App\Filament\Resources\Families\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class FamilyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('attributes.name'))
                    ->required(),
                TextInput::make('address')
                    ->label(__('attributes.address')),
                TextInput::make('postcode')
                    ->label(__('attributes.postcode')),
                TextInput::make('city')
                    ->label(__('attributes.city')),
                TextInput::make('email')
                    ->label(__('attributes.email'))
                    ->email(),
                TextInput::make('phone')
                    ->label(__('attributes.phone'))
                    ->tel(),
                TextInput::make('nb_children')
                    ->label(__('attributes.nb_children'))
                    ->numeric(),
                DateTimePicker::make('member_since')
                    ->label(__('attributes.member_since')),
                DateTimePicker::make('security_deposit')
                    ->label(__('attributes.security_deposit')),
                Textarea::make('notes')
                    ->label(__('attributes.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
