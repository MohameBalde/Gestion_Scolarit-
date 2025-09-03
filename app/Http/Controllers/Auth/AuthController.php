<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Etudiant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    /**
     * Créer un compte étudiant (accessible par les employés de la scolarité)
     */
    public function registerStudent(Request $request)
    {
        // Seuls les admins et les éditeurs peuvent créer des comptes étudiants
        if (!auth()->check() || !(auth()->user()->hasRole('admin') || auth()->user()->hasRole('editeur'))) {
            return response()->json([
                'message' => 'Non autorisé à créer un compte étudiant'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'cni' => 'required|string|unique:etudiants,cni',
            'date_naissance' => 'required|date',
            'lieu_naissance' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Création de l'utilisateur étudiant
        $user = User::create([
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telephone' => $request->telephone,
            'adresse' => $request->adresse,
            'actif' => true,
        ]);

        // Création du profil étudiant
        $etudiant = new Etudiant([
            'cni' => $request->cni,
            'date_naissance' => $request->date_naissance,
            'lieu_naissance' => $request->lieu_naissance,
            'adresse' => $request->adresse,
            'telephone' => $request->telephone,
        ]);

        $user->etudiant()->save($etudiant);
        $user->assignRole('etudiant');

        return response()->json([
            'message' => 'Compte étudiant créé avec succès',
            'user' => $user->load('etudiant')
        ], 201);
    }

    /**
     * Créer un compte employé (admin ou éditeur) - accessible uniquement par l'admin
     */
    public function registerStaff(Request $request)
    {
        // Seul l'admin peut créer des comptes staff
        if (!auth()->check() || !auth()->user()->hasRole('admin')) {
            return response()->json([
                'message' => 'Non autorisé à créer un compte employé'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'role' => 'required|in:admin,editeur',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Création de l'utilisateur staff
        $user = User::create([
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telephone' => $request->telephone,
            'adresse' => $request->adresse,
            'actif' => true,
        ]);

        // Assignation du rôle
        $user->assignRole($request->role);

        return response()->json([
            'message' => 'Compte employé créé avec succès',
            'user' => $user
        ], 201);
    }

    /**
     * Inscription publique (désactivée pour les étudiants)
     */
    public function register(Request $request)
    {
        return response()->json([
            'message' => 'L\'inscription publique est désactivée. Veuillez contacter un administrateur.'
        ], 403);
    }

    /**
     * Authentifier un utilisateur et générer un token
     */
    public function login(Request $request)
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Identifiants invalides'
            ], 401);
        }

        $user = User::where('email', $request->email)
            ->with('roles')
            ->firstOrFail();

        // Vérifier si le compte est actif
        if (!$user->actif) {
            return response()->json([
                'message' => 'Votre compte est désactivé. Veuillez contacter l\'administrateur.'
            ], 403);
        }

        // Supprimer les tokens existants
        $user->tokens()->delete();

        // Créer un nouveau token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Déconnecter l'utilisateur (invalider le token)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }

    /**
     * Récupérer les informations de l'utilisateur connecté
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load('roles');
        
        return response()->json($user);
    }
}
