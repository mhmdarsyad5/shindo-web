<x-filament-panels::page>
    <style>
        .me-wrap { display: flex; flex-direction: column; gap: 16px; }
        .me-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .dark .me-card { background: #18181b; border-color: #27272a; }
        .me-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .me-group { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .me-btn-primary { display: inline-flex; align-items: center; gap: 8px; background: #0067b1; color: #fff; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: 0; }
        .me-btn-primary:hover { background: #00528e; }
        .me-folder-input { display: inline-flex; align-items: center; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
        .dark .me-folder-input { border-color: #3f3f46; }
        .me-folder-input input { border: 0; background: transparent; padding: 7px 12px; font-size: 13px; width: 160px; outline: none; }
        .me-folder-input button { border: 0; border-left: 1px solid #d1d5db; background: #f9fafb; color: #0067b1; padding: 7px 12px; font-weight: 700; cursor: pointer; }
        .dark .me-folder-input button { border-left-color: #3f3f46; background: #27272a; }
        .me-input, .me-select { border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 12px; font-size: 13px; background: #fff; color: #111827; }
        .dark .me-input, .dark .me-select { border-color: #3f3f46; background: #27272a; color: #f4f4f5; }
        .me-breadcrumbs { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #6b7280; }
        .me-breadcrumbs button { background: none; border: 0; padding: 0; font-weight: 600; color: inherit; cursor: pointer; }
        .me-breadcrumbs button:hover { color: #0067b1; }
        .me-layout { display: grid; grid-template-columns: 1fr; gap: 16px; }
        @media (min-width: 1024px) { .me-layout { grid-template-columns: 3fr 1fr; align-items: start; } }
        .me-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
        .me-folder { display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; cursor: pointer; transition: border-color .15s; }
        .dark .me-folder { border-color: #3f3f46; }
        .me-folder:hover, .me-folder.is-selected { border-color: #0067b1; background: rgba(0,103,177,.06); }
        .me-file { display: flex; flex-direction: column; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color .15s; }
        .dark .me-file { border-color: #3f3f46; }
        .me-file:hover, .me-file.is-selected { border-color: #0067b1; box-shadow: 0 0 0 1px #0067b1; }
        .me-thumb { height: 112px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; padding: 8px; }
        .dark .me-thumb { background: #27272a; }
        .me-thumb img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .me-meta { padding: 8px 10px; }
        .me-name { font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .me-size { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .me-btn-danger { width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #fca5a5; color: #dc2626; background: transparent; font-size: 12px; font-weight: 600; cursor: pointer; }
        .me-btn-danger:hover { background: #fef2f2; }
        .dark .me-btn-danger { border-color: #7f1d1d; color: #f87171; }
    </style>

    <div class="me-wrap">
        {{-- Top Toolbar --}}
        <div class="me-card me-toolbar">
            <div class="me-group">
                <label class="me-btn-primary">
                    <x-heroicon-o-arrow-up-tray style="width:16px;height:16px;flex-shrink:0;" />
                    <span>Upload</span>
                    <input type="file" wire:model="uploads" multiple style="display:none;" accept="image/*,.pdf">
                </label>

                <div class="me-folder-input">
                    <input type="text" wire:model="newFolderName" wire:keydown.enter="createFolder" placeholder="Folder baru...">
                    <button type="button" wire:click="createFolder">+</button>
                </div>
            </div>

            <div class="me-group">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari file..." class="me-input">
                <select wire:model.live="typeFilter" class="me-select">
                    <option value="all">Semua Jenis</option>
                    <option value="image">Gambar</option>
                    <option value="other">Lainnya</option>
                </select>
                <button type="button" wire:click="toggleSelectAll" class="me-select" style="cursor:pointer;font-weight:600;">
                    {{ count($selectedItems) > 0 ? 'Batal Pilih' : 'Pilih Semua' }}
                </button>
                @if(count($selectedItems) > 0)
                    <button type="button" wire:click="deleteSelectedBulk" wire:confirm="Yakin hapus {{ count($selectedItems) }} item terpilih?"
                        style="background:#dc2626;color:#fff;border:0;border-radius:8px;padding:7px 12px;font-size:13px;font-weight:600;cursor:pointer;">
                        Hapus ({{ count($selectedItems) }})
                    </button>
                @endif
            </div>
        </div>

        {{-- Breadcrumbs --}}
        <div class="me-breadcrumbs">
            <button type="button" wire:click="openFolder('')">Media Library</button>
            @foreach($this->breadcrumbs as $crumb)
                <span>/</span>
                <button type="button" wire:click="openFolder('{{ $crumb['path'] }}')">{{ $crumb['name'] }}</button>
            @endforeach
        </div>

        {{-- Main Grid + Detail Inspector --}}
        <div class="me-layout">
            <div class="me-card">
                @if(empty($this->folders) && empty($this->files))
                    <div style="padding:48px 0;text-align:center;font-size:13px;color:#6b7280;">
                        Folder ini masih kosong. Upload file atau buat folder baru di atas.
                    </div>
                @else
                    <div class="me-grid">
                        @foreach($this->folders as $folder)
                            @php $folderKey = 'folder:' . $folder['path']; @endphp
                            <div
                                wire:click="selectItem('{{ $folder['path'] }}', 'folder')"
                                wire:dblclick="openFolder('{{ $folder['path'] }}')"
                                class="me-folder {{ $selectedPath === $folder['path'] || in_array($folderKey, $selectedItems, true) ? 'is-selected' : '' }}">
                                <input type="checkbox" wire:model.live="selectedItems" value="{{ $folderKey }}" wire:click.stop
                                    style="width:15px;height:15px;accent-color:#0067b1;cursor:pointer;flex-shrink:0;">
                                <x-heroicon-s-folder style="width:22px;height:22px;flex-shrink:0;color:#f59e0b;" />
                                <span class="me-name" style="font-size:13px;">{{ $folder['name'] }}</span>
                            </div>
                        @endforeach

                        @foreach($this->files as $file)
                            @php $fileKey = 'file:' . $file['path']; @endphp
                            <div
                                wire:click="selectItem('{{ $file['path'] }}', 'file')"
                                class="me-file {{ $selectedPath === $file['path'] || in_array($fileKey, $selectedItems, true) ? 'is-selected' : '' }}"
                                style="position:relative;">
                                <input type="checkbox" wire:model.live="selectedItems" value="{{ $fileKey }}" wire:click.stop
                                    style="position:absolute;top:8px;left:8px;width:15px;height:15px;accent-color:#0067b1;cursor:pointer;z-index:2;">
                                <div class="me-thumb">
                                    @if($file['is_image'])
                                        <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy">
                                    @else
                                        <x-heroicon-o-document style="width:36px;height:36px;color:#9ca3af;" />
                                    @endif
                                </div>
                                <div class="me-meta">
                                    <div class="me-name">{{ $file['name'] }}</div>
                                    <div class="me-size">{{ $file['size'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Detail Inspector --}}
            <div class="me-card">
                <div style="margin-bottom:12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;">
                    Detail Item
                </div>

                @if($this->selectedDetails)
                    @php $detail = $this->selectedDetails; @endphp
                    @if($detail['kind'] === 'file')
                        <div style="display:flex;flex-direction:column;gap:12px;">
                            @if($detail['is_image'])
                                <div style="border:1px solid #e5e7eb;border-radius:8px;padding:8px;background:#f9fafb;display:flex;justify-content:center;">
                                    <img src="{{ $detail['url'] }}" alt="{{ $detail['name'] }}" style="max-height:176px;max-width:100%;object-fit:contain;">
                                </div>
                            @endif
                            <div style="font-size:12px;line-height:1.5;word-break:break-all;">
                                <div style="font-weight:700;">{{ $detail['name'] }}</div>
                                <div style="color:#6b7280;">Path: <code>{{ $detail['path'] }}</code></div>
                                <div style="color:#6b7280;">Ukuran: {{ $detail['size'] }}</div>
                                <div style="color:#6b7280;">Diubah: {{ $detail['modified'] }}</div>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                <button type="button"
                                    x-data
                                    x-on:click="navigator.clipboard.writeText(@js($detail['url'])); $tooltip('URL disalin!')"
                                    class="me-btn-primary" style="justify-content:center;width:100%;">
                                    Copy URL
                                </button>
                                <button type="button" wire:click="deleteSelected" wire:confirm="Yakin hapus file ini?" class="me-btn-danger">
                                    Hapus File
                                </button>
                            </div>
                        </div>
                    @else
                        <div style="display:flex;flex-direction:column;gap:10px;font-size:12px;">
                            <div style="display:flex;align-items:center;gap:8px;font-weight:700;">
                                <x-heroicon-s-folder style="width:20px;height:20px;color:#f59e0b;" />
                                <span>{{ $detail['name'] }}</span>
                            </div>
                            <div style="color:#6b7280;">Path: <code>{{ $detail['path'] }}</code></div>
                            <button type="button" wire:click="openFolder('{{ $detail['path'] }}')" class="me-btn-primary" style="justify-content:center;width:100%;">
                                Buka Folder
                            </button>
                            <button type="button" wire:click="deleteSelected" wire:confirm="Yakin hapus folder beserta seluruh isinya?" class="me-btn-danger">
                                Hapus Folder
                            </button>
                        </div>
                    @endif
                @else
                    <div style="padding:40px 0;text-align:center;font-size:12px;color:#9ca3af;">
                        Pilih folder atau file untuk melihat informasi detail.
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
