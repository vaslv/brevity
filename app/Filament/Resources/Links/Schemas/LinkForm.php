<?php

namespace App\Filament\Resources\Links\Schemas;

use App\Models\Domain;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('service_id')
                    ->label(__('resources/link.fields.service_id'))
                    ->relationship('service', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('domain_id')
                    ->label(__('resources/link.fields.domain_id'))
                    ->relationship('domain', 'value')
                    ->getOptionLabelFromRecordUsing(fn (Domain $record): string => $record->display_domain)
                    ->getSearchResultsUsing(fn (string $search): array => Domain::query()->matchingName($search)->limit(50)->get()->pluck('display_domain', 'id')->all())
                    ->searchable()
                    ->preload(),
                TextInput::make('title')
                    ->label(__('resources/link.fields.title'))
                    ->columnSpan(2),
                DateTimePicker::make('valid_since')
                    ->label(__('resources/link.fields.valid_since'))
                    ->helperText(__('resources/link.fields.valid_since_help'))
                    ->seconds(false),
                DateTimePicker::make('valid_until')
                    ->label(__('resources/link.fields.valid_until'))
                    ->helperText(__('resources/link.fields.valid_until_help'))
                    ->seconds(false)
                    ->afterOrEqual('valid_since'),
                TextInput::make('max_clicks')
                    ->label(__('resources/link.fields.max_clicks'))
                    ->helperText(__('resources/link.fields.max_clicks_help'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(2147483647)
                    ->columnSpan(2),
                Toggle::make('forward_query')
                    ->label(__('resources/link.fields.forward_query'))
                    ->helperText(__('resources/link.fields.forward_query_help'))
                    ->required()
                    ->columnSpan(2),
                // JSON editor (not KeyValue) so nested callback templates — which
                // the API supports, e.g. {"meta":{"referrer":"..."}} — round-trip
                // without being flattened/corrupted.
                Textarea::make('callback_data')
                    ->label(__('resources/link.fields.callback_data'))
                    ->helperText(__('resources/link.fields.callback_data_help'))
                    ->rows(8)
                    ->rules(['nullable', 'json'])
                    ->formatStateUsing(fn ($state): ?string => filled($state)
                        ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
                        : null)
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? json_decode($state, true) : null)
                    ->nullable()
                    ->columnSpan(2),
            ]);
    }
}
