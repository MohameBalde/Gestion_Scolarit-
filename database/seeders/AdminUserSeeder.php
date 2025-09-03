<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Créer l'utilisateur admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@ecole.fr'],
            [
                'nom' => 'Admin',
                'prenom' => 'Administrateur',
                'password' => Hash::make('password'),
                'actif' => true,
            ]
        );

        // Créer le rôle admin s'il n'existe pas
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        
        // Donner tous les droits au rôle admin
        $permissions = Permission::all();
        $adminRole->syncPermissions($permissions);
        
        // Assigner le rôle admin à l'utilisateur
        $admin->syncRoles([$adminRole->id]);

        $this->command->info('Utilisateur admin créé avec succès!');
        $this->command->info('Email: admin@ecole.fr');
        $this->command->info('Mot de passe: password');
    }
}
