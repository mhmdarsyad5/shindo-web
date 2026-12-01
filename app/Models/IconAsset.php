<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IconAsset extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(function (IconAsset $iconAsset): void {
            if ($iconAsset->file_path && str_ends_with(strtolower($iconAsset->file_path), '.svg')) {
                $disk = Storage::disk('public');
                if ($disk->exists($iconAsset->file_path)) {
                    $raw = $disk->get($iconAsset->file_path);
                    $sanitized = HtmlSanitizer::sanitizeSvg($raw);
                    if ($sanitized !== $raw) {
                        $disk->put($iconAsset->file_path, $sanitized);
                    }
                }
            }
        });
    }

    /**
     * Get the full URL to the icon asset.
     */
    public function getUrlAttribute(): string
    {
        if (! $this->file_path) {
            return '';
        }

        if (str_starts_with($this->file_path, 'http://') || str_starts_with($this->file_path, 'https://')) {
            return $this->file_path;
        }

        if (Storage::disk('public')->exists($this->file_path)) {
            return Storage::disk('public')->url($this->file_path);
        }

        if (file_exists(public_path($this->file_path))) {
            return asset($this->file_path);
        }

        return Storage::disk('public')->url($this->file_path);
    }

    /**
     * Resolve icon HTML (either uploaded asset <img> or SVG preset).
     */
    public static function renderIcon(?string $icon, string $class = 'w-5 h-5'): string
    {
        if (empty($icon)) {
            return '';
        }

        $styleAttr = (str_contains($class, 'brightness-0') && str_contains($class, 'invert'))
            ? ' style="filter: brightness(0) invert(1);"'
            : '';

        // Only resolve DB IconAsset when explicitly prefixed with "asset:"
        if (str_starts_with($icon, 'asset:')) {
            $cleanKey = substr($icon, 6);
            static $cachedAssets = null;
            $cachedAssets ??= static::all()->keyBy('key');
            $asset = $cachedAssets->get($cleanKey);

            if ($asset && $asset->url) {
                $safeTitle = e($asset->title);
                $safeUrl = e($asset->url);

                return '<img src="'.$safeUrl.'" alt="'.$safeTitle.'" class="'.e($class).' object-contain inline-block"'.$styleAttr.'>';
            }

            return '';
        }

        // If it's a direct file path stored
        if (str_contains($icon, '/') && (str_ends_with($icon, '.svg') || str_ends_with($icon, '.png') || str_ends_with($icon, '.webp'))) {
            $url = Storage::disk('public')->url($icon);

            return '<img src="'.e($url).'" alt="Icon" class="'.e($class).' object-contain inline-block"'.$styleAttr.'>';
        }

        return '';
    }

    /**
     * Get options array for Filament Select fields.
     */
    public static function getSelectOptions(array $presets = []): array
    {
        $options = [];

        $customIcons = static::orderBy('title')->get();
        if ($customIcons->isNotEmpty()) {
            $customGroup = [];
            foreach ($customIcons as $item) {
                $customGroup['asset:'.$item->key] = $item->title;
            }
            $options['Custom Icons (Icons & Assets)'] = $customGroup;
        }

        if (! empty($presets)) {
            $options['System Presets'] = $presets;
        }

        return $options;
    }
}
