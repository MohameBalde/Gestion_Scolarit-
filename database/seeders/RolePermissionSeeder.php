<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    /**
     * Exécute le seeder.
     */
    public function run(): void
    {
        // Réinitialiser les rôles et permissions mis en cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Créer les permissions
        $permissions = [
            // Gestion des utilisateurs
            'view users',
            'create users',
            'edit users',
            'delete users',
            'toggle user status',
            
            // Gestion des étudiants
            'view etudiants',
            'create etudiants',
            'edit etudiants',
            'delete etudiants',
            'export etudiants',
            
            // Gestion des enseignants
            'view enseignants',
            'create enseignants',
            'edit enseignants',
            'delete enseignants',
            
            // Gestion des matières
            'view matieres',
            'create matieres',
            'edit matieres',
            'delete matieres',
            
            // Gestion des notes
            'view notes',
            'create notes',
            'edit notes',
            'delete notes',
            'export notes',
            
            // Gestion des présences
            'view presences',
            'create presences',
            'edit presences',
            'delete presences',
            'export presences',
            
            // Gestion des emplois du temps
            'view emplois_du_temps',
            'create emplois_du_temps',
            'edit emplois_du_temps',
            'delete emplois_du_temps',
            
            // Gestion des salles
            'view salles',
            'create salles',
            'edit salles',
            'delete salles',
            
            // Gestion des inscriptions
            'view inscriptions',
            'create inscriptions',
            'edit inscriptions',
            'delete inscriptions',
            'valider inscriptions',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Créer les rôles et attribuer les permissions
        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->syncPermissions(Permission::all());

        $enseignantRole = Role::findOrCreate('enseignant', 'web');
        $enseignantRole->syncPermissions([
            'view etudiants',
            'view matieres',
            'view notes', 'create notes', 'edit notes',
            'view presences', 'create presences', 'edit presences',
            'view emplois_du_temps',
        ]);

        $etudiantRole = Role::findOrCreate('etudiant', 'web');
        $etudiantRole->syncPermissions([
            'view notes',
            'view presences',
            'view emplois_du_temps',
        ]);

        // Créer le rôle éditeur avec des permissions limitées
        $editeurRole = Role::findOrCreate('editeur', 'web');
        $editeurRole->syncPermissions([
            // Gestion des étudiants
            'view etudiants', 'create etudiants', 'edit etudiants',
            
            // Gestion des inscriptions
            'view inscriptions', 'create inscriptions', 'edit inscriptions', 'valider inscriptions',
            
            // Gestion des notes
            'view notes', 'create notes', 'edit notes', 'export notes',
            
            // Gestion des présences
            'view presences', 'create presences', 'edit presences', 'export presences',
            
            // Consultation des emplois du temps et salles
            'view emplois_du_temps', 'view salles'
        ]);

        // Créer un utilisateur administrateur par défaut
        $admin = User::firstOrCreate(
            ['email' => 'admin@ecole.fr'],
            [
                'nom' => 'Admin',
                'prenom' => 'Administrateur',
                'password' => bcrypt('password'),
                'actif' => true,
            ]
        );

        if (!$admin->hasRole('admin')) {
            $admin->assignRole('admin');
        }
    }
}
