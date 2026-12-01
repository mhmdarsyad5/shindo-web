<?php

namespace App\Filament\Resources\Seos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SeosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('page')
                    ->label('Page')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('meta_title')
                    ->label('Meta Title')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('meta_description')
                    ->label('Meta Description')
                    ->limit(60)
                    ->toggleable(),
                ImageColumn::make('og_image')
                    ->label('OG Image')
                    ->disk('public'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
