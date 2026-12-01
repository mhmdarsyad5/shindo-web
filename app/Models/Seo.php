<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Seo extends Model
{
    protected $fillable = [
        'page',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
    ];

    protected static function booted(): void
    {
        static::saving(function (Seo $seo): void {
            if (! empty($seo->page)) {
                $seo->page = strtolower(trim($seo->page));
            }
        });

        static::saved(function (Seo $seo): void {
            Cache::forget("seo_{$seo->page}");
        });

        static::deleted(function (Seo $seo): void {
            Cache::forget("seo_{$seo->page}");
        });
    }

    /**
     * Resolve OG image URL from storage or public assets.
     */
    public function getOgImageUrlAttribute(): string
    {
        $path = $this->og_image;

        if ($path) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
            if (file_exists(public_path($path))) {
                return asset($path);
            }
            $filename = basename($path);
            if (file_exists(public_path('images/'.$filename))) {
                return asset('images/'.$filename);
            }
        }

        return '';
    }
}
