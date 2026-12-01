<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $modules = [
            'posts',
            'blog_categories',
            'blog_tags',
            'products',
            'truck_series',
            'services',
            'leads',
            'seos',
            'site_settings',
            'homepage_settings',
            'about_settings',
            'contact_settings',
            'service_settings',
            'spareparts_settings',
            'icon_assets',
            'users',
            'roles',
            'activity_logs',
            'media_explorer',
        ];

        $actions = ['view', 'create', 'update', 'delete'];

        $allPermissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $name = "{$action}_{$module}";
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $allPermissions[] = $name;
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($allPermissions);

        $editorModules = ['posts', 'blog_categories', 'blog_tags', 'products', 'truck_series', 'services', 'leads', 'seos', 'icon_assets', 'media_explorer'];
        $editorPermissions = [];
        foreach ($editorModules as $module) {
            foreach (['view', 'create', 'update'] as $action) {
                $editorPermissions[] = "{$action}_{$module}";
            }
        }

        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions($editorPermissions);

        User::where('is_admin', true)->get()->each(function (User $user) use ($superAdmin): void {
            if (! $user->hasRole($superAdmin)) {
                $user->assignRole($superAdmin);
            }
        });
    }
}
