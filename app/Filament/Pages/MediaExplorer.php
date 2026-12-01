<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use UnitEnum;

class MediaExplorer extends Page
{
    use WithFileUploads;

    protected static string|UnitEnum|null $navigationGroup = 'Content Management';

    protected static ?string $navigationLabel = 'Media Explorer';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected string $view = 'filament.pages.media-explorer';

    public string $currentPath = '';

    public string $search = '';

    public string $typeFilter = 'all';

    public string $newFolderName = '';

    /** @var array<int, mixed> */
    public array $uploads = [];

    public ?string $selectedPath = null;

    public ?string $selectedKind = null;

    /** @var array<int, string> */
    public array $selectedItems = [];

    public function updatedUploads(): void
    {
        $this->validate([
            'uploads.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif,svg,pdf'],
        ]);

        $disk = Storage::disk('public');
        $targetDir = $this->sanitizePath($this->currentPath);
        $count = 0;

        foreach ($this->uploads as $file) {
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $ext = strtolower($file->getClientOriginalExtension());
            $safeName = Str::slug($originalName ?: 'file').'-'.Str::lower(Str::random(4)).'.'.$ext;
            $file->storeAs($targetDir, $safeName, 'public');
            $count++;
        }

        $this->uploads = [];

        if ($count > 0) {
            Notification::make()
                ->title("{$count} file berhasil diupload.")
                ->success()
                ->send();
        }
    }

    public function createFolder(): void
    {
        $clean = Str::slug(trim($this->newFolderName));
        if ($clean === '') {
            return;
        }

        $target = ltrim($this->sanitizePath($this->currentPath).'/'.$clean, '/');
        Storage::disk('public')->makeDirectory($target);
        $this->newFolderName = '';

        Notification::make()
            ->title("Folder '{$clean}' dibuat.")
            ->success()
            ->send();
    }

    public function openFolder(string $path): void
    {
        $this->currentPath = $this->sanitizePath($path);
        $this->selectedPath = null;
        $this->selectedKind = null;
        $this->selectedItems = [];
    }

    public function selectItem(string $path, string $kind): void
    {
        $this->selectedPath = $this->sanitizePath($path);
        $this->selectedKind = $kind;
    }

    public function toggleSelectAll(): void
    {
        if (count($this->selectedItems) > 0) {
            $this->selectedItems = [];

            return;
        }

        $this->selectedItems = collect($this->folders)
            ->map(fn (array $f): string => 'folder:'.$f['path'])
            ->merge(collect($this->files)->map(fn (array $f): string => 'file:'.$f['path']))
            ->values()
            ->all();
    }

    public function deleteSelectedBulk(): void
    {
        if (empty($this->selectedItems)) {
            return;
        }

        $disk = Storage::disk('public');
        $count = 0;

        foreach ($this->selectedItems as $item) {
            if (! str_contains($item, ':')) {
                continue;
            }
            [$kind, $rawPath] = explode(':', $item, 2);
            $safe = $this->sanitizePath($rawPath);

            if ($safe === '' || $safe === '.gitignore') {
                continue;
            }

            if ($kind === 'folder') {
                $disk->deleteDirectory($safe);
            } else {
                $disk->delete($safe);
            }

            if ($this->selectedPath === $safe) {
                $this->selectedPath = null;
                $this->selectedKind = null;
            }
            $count++;
        }

        $this->selectedItems = [];

        if ($count > 0) {
            Notification::make()
                ->title("{$count} item berhasil dihapus.")
                ->success()
                ->send();
        }
    }

    public function deleteSelected(): void
    {
        if (! $this->selectedPath) {
            return;
        }

        $disk = Storage::disk('public');
        $safe = $this->sanitizePath($this->selectedPath);

        if ($safe === '' || $safe === '.gitignore') {
            return;
        }

        if ($this->selectedKind === 'folder') {
            $disk->deleteDirectory($safe);
        } else {
            $disk->delete($safe);
        }

        $this->selectedPath = null;
        $this->selectedKind = null;

        Notification::make()
            ->title('Item berhasil dihapus.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, array{name: string, path: string}>
     */
    #[Computed]
    public function breadcrumbs(): array
    {
        if ($this->currentPath === '') {
            return [];
        }

        $segments = explode('/', $this->currentPath);
        $crumbs = [];
        $acc = '';

        foreach ($segments as $segment) {
            $acc = ltrim($acc.'/'.$segment, '/');
            $crumbs[] = ['name' => $segment, 'path' => $acc];
        }

        return $crumbs;
    }

    /**
     * @return array<int, array{name: string, path: string}>
     */
    #[Computed]
    public function folders(): array
    {
        $disk = Storage::disk('public');
        $dirs = $disk->directories($this->currentPath);

        return collect($dirs)
            ->map(fn (string $dir): array => [
                'name' => basename($dir),
                'path' => $dir,
            ])
            ->filter(fn (array $item): bool => $this->search === '' || str_contains(strtolower($item['name']), strtolower($this->search)))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, path: string, url: string, is_image: bool, size: string, modified: string}>
     */
    #[Computed]
    public function files(): array
    {
        $disk = Storage::disk('public');
        $allFiles = $disk->files($this->currentPath);
        $imageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

        return collect($allFiles)
            ->filter(fn (string $file): bool => basename($file) !== '.gitignore')
            ->map(function (string $file) use ($disk, $imageExts): array {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $isImage = in_array($ext, $imageExts, true);
                $bytes = $disk->size($file);
                $sizeFormatted = $bytes >= 1048576
                    ? number_format($bytes / 1048576, 2).' MB'
                    : number_format($bytes / 1024, 1).' KB';

                return [
                    'name' => basename($file),
                    'path' => $file,
                    'url' => $disk->url($file),
                    'is_image' => $isImage,
                    'size' => $sizeFormatted,
                    'modified' => date('d M Y H:i', $disk->lastModified($file)),
                ];
            })
            ->filter(function (array $item): bool {
                if ($this->typeFilter === 'image' && ! $item['is_image']) {
                    return false;
                }
                if ($this->typeFilter === 'other' && $item['is_image']) {
                    return false;
                }

                return $this->search === '' || str_contains(strtolower($item['name']), strtolower($this->search));
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function selectedDetails(): ?array
    {
        if (! $this->selectedPath) {
            return null;
        }

        if ($this->selectedKind === 'folder') {
            return [
                'kind' => 'folder',
                'name' => basename($this->selectedPath),
                'path' => $this->selectedPath,
            ];
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($this->selectedPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($this->selectedPath, PATHINFO_EXTENSION));
        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
        $bytes = $disk->size($this->selectedPath);

        return [
            'kind' => 'file',
            'name' => basename($this->selectedPath),
            'path' => $this->selectedPath,
            'url' => $disk->url($this->selectedPath),
            'is_image' => $isImage,
            'size' => $bytes >= 1048576
                ? number_format($bytes / 1048576, 2).' MB'
                : number_format($bytes / 1024, 1).' KB',
            'modified' => date('d M Y H:i', $disk->lastModified($this->selectedPath)),
        ];
    }

    protected function sanitizePath(string $path): string
    {
        $path = str_replace(['..', '\\'], ['', '/'], $path);

        return trim($path, '/');
    }
}
