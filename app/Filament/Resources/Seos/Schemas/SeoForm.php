<?php

namespace App\Filament\Resources\Seos\Schemas;

use App\Filament\Support\CmsImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page SEO Metadata')
                    ->schema([
                        TextInput::make('page')
                            ->label('Page Identifier')
                            ->placeholder('e.g. home, produk, layanan, spareparts, tentang-kami, blog, kontak')
                            ->helperText('Mapped automatically to route names (lowercased on save).')
                            ->unique('seos', 'page', ignoreRecord: true)
                            ->maxLength(100)
                            ->required(),

                        TextInput::make('meta_title')
                            ->label('Meta Title')
                            ->placeholder('Recommended max 60-70 characters')
                            ->maxLength(255),

                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Recommended 140-160 characters for search snippets.')
                            ->columnSpanFull(),

                        TextInput::make('meta_keywords')
                            ->label('Meta Keywords')
                            ->placeholder('SHACMAN, Dump Truck, PT SHINDO')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        CmsImageField::make(
                            name: 'og_image',
                            label: 'Open Graph Image (Recommended 1200x630)',
                            directory: 'seo',
                        ),
                    ]),
            ]);
    }
}
