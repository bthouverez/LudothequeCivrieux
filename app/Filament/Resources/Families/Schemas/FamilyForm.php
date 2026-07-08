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
                    ->required(),
                TextInput::make('address'),
                TextInput::make('postcode'),
                TextInput::make('city'),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('nb_children')
                    ->numeric(),
                DateTimePicker::make('member_since'),
                DateTimePicker::make('security_deposit'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
