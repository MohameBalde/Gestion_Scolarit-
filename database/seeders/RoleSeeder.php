<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Création des rôles (s'ils n'existent pas déjà)
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'editeur']);
        Role::firstOrCreate(['name' => 'etudiant']);
        Role::firstOrCreate(['name' => 'enseignant']);

        // Assigner admin au premier utilisateur
        $user = User::find(1);
        if ($user && !$user->hasRole('admin')) {
            $user->assignRole('admin');
        }
    }
}
