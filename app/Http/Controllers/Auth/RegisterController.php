<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    /**
     * Affiche le formulaire d'inscription
     */
    public function create()
    {
        return view('auth.register');
    }

    /**
     * Traite une tentative d'inscription
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:etudiant,enseignant'],
        ]);

        // Vérifier si le rôle Spatie existe
        $role = Role::where('name', $validated['role'])->first();
        
        if (!$role) {
            return back()->withErrors([
                'role' => 'Le rôle spécifié est invalide.',
            ])->withInput();
        }

        // Démarrer une transaction pour s'assurer que tout se passe bien
        return DB::transaction(function () use ($validated, $role) {
            // Créer l'utilisateur
            $user = User::create([
                'nom' => $validated['nom'],
                'prenom' => $validated['prenom'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'email_verified_at' => null, // L'email n'est pas vérifié par défaut
            ]);

            // Attribuer le rôle Spatie à l'utilisateur
            $user->assignRole($role);

            // Créer le profil spécifique en fonction du rôle
            if ($validated['role'] === 'etudiant') {
                $this->createEtudiant($user);
            } elseif ($validated['role'] === 'enseignant') {
                $this->createEnseignant($user);
            }

            // Déclencher l'événement d'inscription (envoi de l'email de vérification)
            event(new Registered($user));

            // Connecter l'utilisateur
            Auth::login($user);

            // Rediriger vers la page de vérification d'email
            return redirect()->route('verification.notice');
        });
    }

    /**
     * Crée un profil étudiant pour l'utilisateur
     */
    protected function createEtudiant(User $user)
    {
        return Etudiant::create([
            'user_id' => $user->id,
            'matricule' => 'ETU' . now()->format('Y') . str_pad(Etudiant::count() + 1, 5, '0', STR_PAD_LEFT),
            'date_naissance' => now()->subYears(20), // Valeur par défaut
            'lieu_naissance' => 'Non spécifié',
            'adresse' => 'Non spécifiée',
            'telephone' => '0000000000',
            'nationalite' => 'Non spécifiée',
        ]);
    }

    /**
     * Crée un profil enseignant pour l'utilisateur
     */
    protected function createEnseignant(User $user)
    {
        return Enseignant::create([
            'user_id' => $user->id,
            'matricule' => 'ENS' . now()->format('Y') . str_pad(Enseignant::count() + 1, 5, '0', STR_PAD_LEFT),
            'date_naissance' => now()->subYears(30), // Valeur par défaut
            'lieu_naissance' => 'Non spécifié',
            'adresse' => 'Non spécifiée',
            'telephone' => '0000000000',
            'grade' => 'Maitre assistant', // Valeur par défaut
            'specialite' => 'Informatique', // Valeur par défaut
        ]);
    }
}
