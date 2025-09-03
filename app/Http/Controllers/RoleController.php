<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    /**
     * Affiche la liste des rôles avec leurs permissions
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $this->authorize('view users');
        
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all()->groupBy(function($permission) {
            return explode(' ', $permission->name)[0];
        });
        
        return response()->json([
            'roles' => $roles,
            'permissions' => $permissions
        ]);
    }

    /**
     * Crée un nouveau rôle avec des permissions
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create users');
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,name'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);
        $role->syncPermissions($request->permissions);

        return response()->json([
            'message' => 'Rôle créé avec succès',
            'role' => $role->load('permissions')
        ], 201);
    }

    /**
     * Affiche un rôle spécifique avec ses permissions
     *
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $this->authorize('view users');
        
        $role = Role::with('permissions')->findOrFail($id);
        return response()->json($role);
    }

    /**
     * Met à jour un rôle et ses permissions
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $this->authorize('edit users');
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:roles,name,' . $id,
            'permissions' => 'required|array',
            'permissions.*' => 'exists:permissions,name'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $role = Role::findOrFail($id);
        
        // Empêcher la modification des rôles système
        if (in_array($role->name, ['admin', 'enseignant', 'etudiant'])) {
            return response()->json([
                'message' => 'Ce rôle système ne peut pas être modifié.'
            ], 403);
        }
        
        $role->name = $request->name;
        $role->save();
        
        $role->syncPermissions($request->permissions);

        return response()->json([
            'message' => 'Rôle mis à jour avec succès',
            'role' => $role->load('permissions')
        ]);
    }

    /**
     * Supprime un rôle
     *
     * @param  string  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $this->authorize('delete users');
        
        $role = Role::findOrFail($id);
        
        // Empêcher la suppression des rôles système
        if (in_array($role->name, ['admin', 'enseignant', 'etudiant'])) {
            return response()->json([
                'message' => 'Ce rôle système ne peut pas être supprimé.'
            ], 403);
        }
        
        // Vérifier si le rôle est utilisé
        $usersCount = DB::table('model_has_roles')
            ->where('role_id', $id)
            ->count();
            
        if ($usersCount > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer ce rôle car il est attribué à des utilisateurs.'
            ], 422);
        }
        
        $role->delete();
        
        return response()->json([
            'message' => 'Rôle supprimé avec succès'
        ]);
    }
    
    /**
     * Liste toutes les permissions disponibles
     *
     * @return \Illuminate\Http\Response
     */
    public function permissions()
    {
        $this->authorize('view users');
        
        $permissions = Permission::all()->groupBy(function($permission) {
            return explode(' ', $permission->name)[0];
        });
        
        return response()->json($permissions);
    }
}
