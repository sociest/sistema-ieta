<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Este seeder debe ejecutarse al final de DatabaseSeeder para que User::count()
     * solo sea > 0 cuando la base de datos se haya poblado completamente con éxito.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $adminRole = Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);

        // Eliminar usuario de prueba heredado si existiera en producción
        User::whereRaw('LOWER(name) LIKE ?', ['%cermiedo%'])->delete();

        $users = User::all();
        if ($users->isNotEmpty()) {
            foreach ($users as $user) {
                if ($user->roles->isEmpty()) {
                    $user->assignRole($adminRole);
                }
                if ($user->is_active === null) {
                    $user->is_active = true;
                    $user->save();
                }
            }
        }

        $defaultAdmins = [
            [
                'email' => 'ieta@umsa.bo',
                'name' => 'Administrador IETA',
                'password' => 'Admin*2026',
            ],
            [
                'email' => 'ieta.estadistica@umsa.bo',
                'name' => 'Administrador Estadística IETA',
                'password' => 'Admin2*2026',
            ],
        ];

        foreach ($defaultAdmins as $adminData) {
            $admin = User::updateOrCreate(
                ['email' => $adminData['email']],
                [
                    'name' => $adminData['name'],
                    'password' => Hash::make($adminData['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $admin->syncRoles([$adminRole]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
