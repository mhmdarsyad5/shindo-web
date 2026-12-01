<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->getStateUsing(fn (ActivityLog $record): string => $record->user?->name ?? 'Guest / System')
                    ->searchable(),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state): string => match (strtoupper($state)) {
                        'LOGIN' => 'warning',
                        'CREATE' => 'success',
                        'UPDATE' => 'info',
                        'DELETE' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi Activity')
                    ->searchable()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Filter Aksi')
                    ->options([
                        'LOGIN' => 'LOGIN',
                        'CREATE' => 'CREATE',
                        'UPDATE' => 'UPDATE',
                        'DELETE' => 'DELETE',
                    ]),
            ]);
    }
}
