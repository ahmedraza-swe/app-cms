<?php

namespace App\Filament\Dashboard\Resources\Applications;

use UnitEnum;
use BackedEnum;
use Filament\Tables\Table;
use App\Models\Application;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Filters\Filter;
use App\Filament\Dashboard\Resources\Applications\Pages\EditApplication;
use App\Filament\Dashboard\Resources\Applications\Pages\ListApplications;
use App\Filament\Dashboard\Resources\Applications\Pages\CreateApplication;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    // Sidebar
    protected static ?string $navigationLabel = 'Applications';
    protected static BackedEnum|string|null $navigationIcon = null;
    protected static UnitEnum|string|null $navigationGroup = 'Team';
    protected static ?int $navigationSort = 10;

    // Form schema
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('name')
                    ->label('Application Name')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    // Table schema
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('name')->sortable()->searchable(),
                BooleanColumn::make('is_active')->label('Active'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Filter::make('Active')
                    ->query(fn($query) => $query->where('is_active', true)),
            ]);
    }

    // Pages
    public static function getPages(): array
    {
        return [
            'index' => ListApplications::route('/'),
            'create' => CreateApplication::route('/create'),
            'edit' => EditApplication::route('/{record}/edit'),
        ];
    }
}
