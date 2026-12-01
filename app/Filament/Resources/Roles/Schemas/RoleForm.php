<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Peran')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama Peran')
                                ->placeholder('e.g. super_admin, editor')
                                ->unique('roles', 'name', ignoreRecord: true)
                                ->required()
                                ->maxLength(100),
                            TextInput::make('guard_name')
                                ->label('Guard Name')
                                ->default('web')
                                ->required()
                                ->maxLength(50),
                        ]),
                    ]),

                Section::make('Hak Akses (Permissions)')
                    ->schema([
                        CheckboxList::make('permissions')
                            ->label('Daftar Izin')
                            ->relationship('permissions', 'name')
                            ->columns(['default' => 2, 'md' => 3, 'lg' => 4])
                            ->searchable()
                            ->bulkToggleable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
