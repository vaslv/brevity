<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Models\Service;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('resources/service.fields.name'))
                    ->required(),
                TextInput::make('callback_url')
                    ->label(__('resources/service.fields.callback_url'))
                    ->helperText(__('resources/service.fields.callback_url_help'))
                    ->url(),
                TextInput::make('write_limit_per_minute')
                    ->label(__('resources/service.fields.write_limit_per_minute'))
                    ->helperText(__('resources/service.fields.write_limit_per_minute_help', ['default' => Service::DEFAULT_WRITE_LIMIT_PER_MINUTE]))
                    ->placeholder((string) Service::DEFAULT_WRITE_LIMIT_PER_MINUTE)
                    ->integer()
                    ->minValue(1)
                    ->maxValue(10000),
            ]);
    }
}
