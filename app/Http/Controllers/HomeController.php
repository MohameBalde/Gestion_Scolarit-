<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index()
    {
        $user = Auth::user();
        
        // Redirection en fonction du rôle
        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->hasRole('enseignant')) {
            return redirect()->route('enseignant.dashboard');
        } elseif ($user->hasRole('etudiant')) {
            return redirect()->route('etudiant.dashboard');
        } elseif ($user->hasRole('editeur') || $user->hasRole('employe')) {
            return redirect()->route('employe.dashboard');
        }
        
        // Données pour les utilisateurs sans rôle spécifique
        $data = [];
        
        // Si l'utilisateur est un étudiant, on charge les données spécifiques
        if ($user->hasRole('etudiant')) {
            $etudiant = $user->etudiant;
            
            // Calcul de la moyenne générale
            $data['moyenneGenerale'] = $etudiant->notes()->avg('valeur') ?? 0;
            
            // Nombre d'absences non justifiées
            $data['absencesNonJustifiees'] = $etudiant->presences()
                ->where('est_present', false)
                ->where('est_justifie', false)
                ->count();
            
            // Prochain examen
            $data['prochainExamen'] = $etudiant->examens()
                ->where('date_examen', '>=', now())
                ->orderBy('date_examen')
                ->first();
                
            // Prochains cours
            $data['prochainsCours'] = $etudiant->seances()
                ->with(['matiere', 'salle'])
                ->where('date_seance', '>=', now())
                ->orderBy('date_seance')
                ->take(3)
                ->get();
        } else {
            // Pour les enseignants et administrateurs, on peut charger d'autres données
            $data['prochainsCours'] = collect(); // Pour éviter les erreurs dans la vue
        }
        
        return view('home', $data);
    }
}
