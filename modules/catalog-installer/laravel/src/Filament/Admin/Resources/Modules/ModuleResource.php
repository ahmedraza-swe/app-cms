<?php

namespace SaasyKit\CatalogInstaller\Filament\Admin\Resources\Modules;

use App\Models\Module;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use SaasyKit\CatalogInstaller\Filament\Admin\Resources\Modules\Pages\ListModules;

class ModuleResource extends Resource
{
    protected static ?string $model = Module::class;

    public static function getNavigationGroup(): ?string
    {
        return __('System');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Modules');
    }

    public static function getModelLabel(): string
    {
        return __('Module');
    }

    public static function form(Schema $schema): Schema
    {
        // Read-only resource for now (we manage via installer)
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('icon_url')
                    ->disk('public')
                    ->label(__('Icon'))
                    ->height(32)
                    ->width(32),
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable()
                    ->sortable(),
                // TextColumn::make('vendor')
                //     ->label(__('Vendor'))
                //     ->searchable()
                //     ->sortable(),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->sortable(),
                TextColumn::make('visibility')
                    ->label(__('Visibility'))
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('Last Updated'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListModules::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canForceDelete($record): bool
    {
        return false;
    }
}
