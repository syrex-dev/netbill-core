<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Master & Pelanggan (Fase 1)
            'users.manage',
            'settings.manage',
            'areas.view',
            'areas.manage',
            'packages.view',
            'packages.manage',
            'customers.view',
            'customers.create',
            'customers.update',

            // Fase berikutnya (disiapkan agar matriks hak akses utuh)
            'customers.import',
            'invoices.view',
            'invoices.manage',
            'payments.record',
            'payments.record_cash',
            'payments.void',
            'whatsapp.send',
            'whatsapp.send_invoice',
            'whatsapp.templates',
            'whatsapp.manage',
            'tickets.manage',
            'devices.manage',
            'expenses.manage',
            'reports.finance',
            'reports.arrears',
            'reports.own_deposit',
            'routers.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $owner = Role::findOrCreate(UserRole::Owner->value, 'web');
        $owner->syncPermissions($permissions);

        $admin = Role::findOrCreate(UserRole::Admin->value, 'web');
        $admin->syncPermissions([
            'areas.view',
            'areas.manage',
            'packages.view',
            'packages.manage',
            'customers.view',
            'customers.create',
            'customers.update',
            'customers.import',
            'invoices.view',
            'invoices.manage',
            'payments.record',
            'whatsapp.send',
            'whatsapp.templates',
            'tickets.manage',
            'devices.manage',
            'reports.arrears',
        ]);

        $collector = Role::findOrCreate(UserRole::Collector->value, 'web');
        $collector->syncPermissions([
            'areas.view',
            'customers.view',
            'invoices.view',
            'payments.record_cash',
            'whatsapp.send_invoice',
            'reports.own_deposit',
        ]);

        $technician = Role::findOrCreate(UserRole::Technician->value, 'web');
        $technician->syncPermissions([
            'areas.view',
            'customers.view',
            'tickets.manage',
            'devices.manage',
        ]);

        // Buat akun Owner awal dari .env bila OWNER_PASSWORD terisi
        $ownerEmail = env('OWNER_EMAIL', 'owner@tantricell.local');
        $ownerPassword = env('OWNER_PASSWORD');

        if (filled($ownerEmail) && filled($ownerPassword)) {
            $ownerUser = User::query()->firstOrCreate(
                ['email' => $ownerEmail],
                [
                    'name' => env('OWNER_NAME', 'Owner TantriCell'),
                    'password' => Hash::make((string) $ownerPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $ownerUser->syncRoles([UserRole::Owner->value]);
        }
    }
}
