<?php

use App\Filament\Pages\MediaExplorer;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RoleAndAdminSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('admin can access users, roles, activity logs, and media explorer in filament', function () {
    $this->seed(RoleAndAdminSeeder::class);
    $admin = User::factory()->admin()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin)->get('/admin/users')->assertStatus(200)->assertSee($admin->email);
    $this->actingAs($admin)->get('/admin/users/create')->assertStatus(200);
    $this->actingAs($admin)->get("/admin/users/{$admin->id}/edit")->assertStatus(200);

    $role = Role::where('name', 'super_admin')->firstOrFail();
    $this->actingAs($admin)->get('/admin/roles')->assertStatus(200)->assertSee('super_admin');
    $this->actingAs($admin)->get('/admin/roles/create')->assertStatus(200);
    $this->actingAs($admin)->get("/admin/roles/{$role->id}/edit")->assertStatus(200);

    $this->actingAs($admin)->get('/admin/activity-logs')->assertStatus(200);
    $this->actingAs($admin)->get('/admin/media-explorer')->assertStatus(200)->assertSee('Media Library')->assertSee('LOGO%20SHINDO.png', false);

    auth()->logout();
    $this->get('/admin/login')->assertStatus(200)->assertSee('LOGO%20SHINDO.png', false);

    expect($admin->fresh()->last_seen_at)->not->toBeNull();
    expect($admin->fresh()->isOnline())->toBeTrue();
});

test('spatie editor role grants panel access even when is_admin flag is false', function () {
    $this->seed(RoleAndAdminSeeder::class);
    $editor = User::factory()->create(['is_admin' => false]);
    $editor->assignRole('editor');

    $this->actingAs($editor)->get('/admin')->assertStatus(200);
});

test('model observers and login event automatically record activity logs', function () {
    $admin = User::factory()->admin()->create(['name' => 'Muhammad Arsyad']);
    $this->actingAs($admin);

    event(new Login('web', $admin, false));

    $post = Post::create([
        'title' => 'Artikel Uji Log',
        'slug' => 'artikel-uji-log',
        'is_published' => true,
    ]);

    $post->update(['title' => 'Artikel Uji Log Updated']);

    expect(ActivityLog::where('action', 'LOGIN')->exists())->toBeTrue();
    expect(ActivityLog::where('action', 'CREATE')->where('description', 'like', '%Artikel Uji Log%')->exists())->toBeTrue();
    expect(ActivityLog::where('action', 'UPDATE')->where('description', 'like', '%Artikel Uji Log Updated%')->exists())->toBeTrue();
});

test('media explorer can create and delete folders on public disk', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test(MediaExplorer::class)
        ->set('newFolderName', 'Brosur Baru')
        ->call('createFolder');

    expect(Storage::disk('public')->exists('brosur-baru'))->toBeTrue();

    Livewire::test(MediaExplorer::class)
        ->call('selectItem', 'brosur-baru', 'folder')
        ->call('deleteSelected');

    expect(Storage::disk('public')->exists('brosur-baru'))->toBeFalse();
});

test('media explorer supports select all and bulk delete', function () {
    Storage::fake('public');
    Storage::disk('public')->makeDirectory('folder-a');
    Storage::disk('public')->put('dokumen.pdf', 'pdf-content');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test(MediaExplorer::class)
        ->call('toggleSelectAll')
        ->assertCount('selectedItems', 2)
        ->call('deleteSelectedBulk');

    expect(Storage::disk('public')->exists('folder-a'))->toBeFalse();
    expect(Storage::disk('public')->exists('dokumen.pdf'))->toBeFalse();
});
