<?php

namespace App\Filament\Pages;

use BackedEnum;
use Database\Seeders\PtspSeeder;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;

class RolePermissionManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';
    protected static ?string $navigationLabel = 'Role & Permission';
    protected static ?string $title = 'Matriks Role & Permission (Preset PTSP)';
    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.role-permission-manager';

    public string $selectedRole = 'PTSP';
    public array $selectedPermissions = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('role.manage'));
    }

    public function mount(): void
    {
        $this->loadRolePermissions($this->selectedRole);
    }

    public function selectRole(string $roleName): void
    {
        $this->selectedRole = $roleName;
        $this->loadRolePermissions($roleName);
    }

    protected function loadRolePermissions(string $roleName): void
    {
        $role = Role::where('name', $roleName)->first();
        $this->selectedPermissions = $role ? $role->permissions->pluck('name')->toArray() : [];
    }

    public function savePermissions(): void
    {
        $role = Role::firstOrCreate(['name' => $this->selectedRole, 'guard_name' => 'web']);
        foreach ($this->selectedPermissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $role->syncPermissions($this->selectedPermissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Notification::make()
            ->title("Hak akses role {$this->selectedRole} berhasil disimpan.")
            ->success()
            ->send();
    }

    public function resetDefault(): void
    {
        $defaults = PtspSeeder::DEFAULT_ROLE_PRESETS[$this->selectedRole] ?? [];
        $this->selectedPermissions = $defaults;
        $this->savePermissions();
    }
}