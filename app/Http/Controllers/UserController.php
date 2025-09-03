<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Etudiant;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Activitylog\Models\Activity;

class UserController extends Controller
{
    /**
     * Affiche la liste des utilisateurs avec leurs rôles
     */
    public function index()
    {
        $this->authorize('view users');
        
        $users = User::with('roles')
            ->withCount('loginHistories')
            ->latest()
            ->paginate(15);
        
        return view('admin.users.index', compact('users'));
    }

    /**
     * Affiche le formulaire de création d'un nouvel utilisateur
     */
    public function create()
    {
        $this->authorize('create users');
        $roles = Role::all();
        
        return view('admin.users.create', compact('roles'));
    }
    
    /**
     * Stocke un nouvel utilisateur dans la base de données
     */
    public function store(Request $request)
    {
        $this->authorize('create users');
        
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,name',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean',
            'email_verified' => 'boolean',
        ]);
        
        try {
            // Création de l'utilisateur
            $user = new User([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'telephone' => $validated['telephone'] ?? null,
                'adresse' => $validated['adresse'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'email_verified_at' => $validated['email_verified'] ?? false ? now() : null,
            ]);
            
            // Gestion de l'avatar
            if ($request->hasFile('avatar')) {
                $path = $request->file('avatar')->store('avatars', 'public');
                $user->avatar_path = $path;
            }
            
            $user->save();
            
            // Attribution des rôles
            $user->syncRoles($validated['roles']);
            
            // Création du profil spécifique si nécessaire
            if (in_array('etudiant', $validated['roles'])) {
                $etudiant = new Etudiant([
                    'cni' => $request->cni ?? null,
                    'date_naissance' => $request->date_naissance ?? null,
                    'lieu_naissance' => $request->lieu_naissance ?? null,
                    'adresse' => $validated['adresse'] ?? null,
                    'telephone' => $validated['telephone'] ?? null,
                ]);
                $user->etudiant()->save($etudiant);
            } elseif (in_array('enseignant', $validated['roles'])) {
                $enseignant = new Enseignant([
                    'specialite' => $request->specialite ?? null,
                    'grade' => $request->grade ?? null,
                ]);
                $user->enseignant()->save($enseignant);
            }
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($user)
                ->withProperties(['attributes' => $user->getAttributes()])
                ->log('Nouvel utilisateur créé');
            
            return redirect()
                ->route('admin.users.show', $user->id)
                ->with('success', 'Utilisateur créé avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création de l\'utilisateur : ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la création de l\'utilisateur.');
        }
    }

    /**
     * Affiche les détails d'un utilisateur
     */
    public function show(User $user)
    {
        $this->authorize('view users');
        
        // Charger les relations nécessaires
        $user->load(['roles', 'etudiant', 'enseignant']);
        $recentActivities = Activity::where('causer_id', $user->id)
            ->latest()
            ->take(10)
            ->get();
        
        return view('admin.users.show', compact('user', 'recentActivities'));
    }

    /**
     * Affiche le formulaire de modification d'un utilisateur
     */
    public function edit(User $user)
    {
        $this->authorize('edit users');
        $roles = Role::all();
        
        return view('admin.users.edit', compact('user', 'roles'));
    }
    
    /**
     * Met à jour un utilisateur existant
     */
    public function update(Request $request, User $user)
    {
        $this->authorize('edit users');
        
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,name',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean',
            'email_verified' => 'boolean',
        ]);
        
        try {
            // Mise à jour des champs de base
            $user->fill([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'telephone' => $validated['telephone'] ?? null,
                'adresse' => $validated['adresse'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'email_verified_at' => $validated['email_verified'] ?? false ? now() : null,
            ]);
            
            // Mise à jour du mot de passe si fourni
            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }
            
            // Gestion de l'avatar
            if ($request->hasFile('avatar')) {
                // Supprimer l'ancien avatar s'il existe
                if ($user->avatar_path) {
                    Storage::disk('public')->delete($user->avatar_path);
                }
                $path = $request->file('avatar')->store('avatars', 'public');
                $user->avatar_path = $path;
            }
            
            $user->save();
            
            // Mise à jour des rôles
            $user->syncRoles($validated['roles']);
            
            // Gestion des profils spécifiques
            if (in_array('etudiant', $validated['roles'])) {
                if ($user->etudiant) {
                    $user->etudiant->update([
                        'cni' => $request->cni ?? $user->etudiant->cni,
                        'date_naissance' => $request->date_naissance ?? $user->etudiant->date_naissance,
                        'lieu_naissance' => $request->lieu_naissance ?? $user->etudiant->lieu_naissance,
                        'adresse' => $validated['adresse'] ?? $user->etudiant->adresse,
                        'telephone' => $validated['telephone'] ?? $user->etudiant->telephone,
                    ]);
                } else {
                    $etudiant = new Etudiant([
                        'cni' => $request->cni ?? null,
                        'date_naissance' => $request->date_naissance ?? null,
                        'lieu_naissance' => $request->lieu_naissance ?? null,
                        'adresse' => $validated['adresse'] ?? null,
                        'telephone' => $validated['telephone'] ?? null,
                    ]);
                    $user->etudiant()->save($etudiant);
                }
                
                // Supprimer le profil enseignant s'il existe
                if ($user->enseignant) {
                    $user->enseignant->delete();
                }
            } elseif (in_array('enseignant', $validated['roles'])) {
                if ($user->enseignant) {
                    $user->enseignant->update([
                        'specialite' => $request->specialite ?? $user->enseignant->specialite,
                        'grade' => $request->grade ?? $user->enseignant->grade,
                    ]);
                } else {
                    $enseignant = new Enseignant([
                        'specialite' => $request->specialite ?? null,
                        'grade' => $request->grade ?? null,
                    ]);
                    $user->enseignant()->save($enseignant);
                }
                
                // Supprimer le profil étudiant s'il existe
                if ($user->etudiant) {
                    $user->etudiant->delete();
                }
            } else {
                // Supprimer les profils spécifiques s'ils existent
                if ($user->etudiant) {
                    $user->etudiant->delete();
                }
                if ($user->enseignant) {
                    $user->enseignant->delete();
                }
            }
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($user)
                ->withProperties(['attributes' => $user->getChanges()])
                ->log('Mise à jour de l\'utilisateur');
            
            return redirect()
                ->route('admin.users.show', $user->id)
                ->with('success', 'Utilisateur mis à jour avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de l\'utilisateur : ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur.');
        }
    }

    /**
     * Supprime un utilisateur
     */
    public function destroy(User $user)
    {
        $this->authorize('delete users');
        
        // Empêcher la suppression de l'utilisateur actuellement connecté
        if ($user->id === auth()->id()) {
            return redirect()
                ->back()
                ->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        
        // Empêcher la suppression d'un super administrateur
        if ($user->hasRole('super-admin')) {
            return redirect()
                ->back()
                ->with('error', 'Vous n\'êtes pas autorisé à supprimer un super administrateur.');
        }
        
        try {
            // Supprimer l'avatar s'il existe
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            
            // Supprimer les profils spécifiques s'ils existent
            if ($user->etudiant) {
                $user->etudiant->delete();
            }
            
            if ($user->enseignant) {
                $user->enseignant->delete();
            }
            
            // Enregistrement de l'activité avant la suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($user)
                ->log('Suppression de l\'utilisateur');
            
            // Supprimer l'utilisateur
            $user->delete();
            
            return redirect()
                ->route('admin.users.index')
                ->with('success', 'Utilisateur supprimé avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'utilisateur : ' . $e->getMessage());
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de l\'utilisateur.');
        }
    }
    
    /**
     * Active ou désactive un utilisateur
     */
    public function toggleStatus(User $user)
    {
        $this->authorize('toggle user status');
        
        $user->actif = !$user->actif;
        $user->save();
        
        $status = $user->actif ? 'activé' : 'désactivé';
        
        return response()->json([
            'message' => "Utilisateur $status avec succès",
            'user' => $user
        ]);
    }
}
