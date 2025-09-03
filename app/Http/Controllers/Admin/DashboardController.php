<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Presence;
use App\Models\Salle;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Affiche le tableau de bord administrateur
     */
    public function index()
    {
        $stats = [
            'total_etudiants' => Etudiant::count(),
            'total_enseignants' => Enseignant::count(),
            'total_matieres' => Matiere::count(),
            'total_salles' => Salle::count(),
            'total_utilisateurs' => User::count(),
            'taux_presence' => $this->getTauxPresenceGlobal(),
            'moyenne_generale' => $this->getMoyenneGlobale(),
            'etudiants_par_classe' => $this->getEtudiantsParClasse(),
            'dernieres_inscriptions' => $this->getDernieresInscriptions(5),
            'dernieres_notes' => $this->getDernieresNotes(5),
            'presences_recentes' => $this->getPresencesRecentes(5),
        ];
        
        return view('admin.dashboard', $stats);
    }
    
    /**
     * Calcule le taux de présence global
     */
    protected function getTauxPresenceGlobal()
    {
        $totalPresences = Presence::whereIn('statut', ['present', 'retard'])->count();
        $totalSeances = Presence::count();
        
        return $totalSeances > 0 ? round(($totalPresences / $totalSeances) * 100, 1) : 0;
    }
    
    /**
     * Calcule la moyenne globale des notes
     */
    protected function getMoyenneGlobale()
    {
        return Note::avg('valeur') ?? 0;
    }
    
    /**
     * Récupère le nombre d'étudiants par classe
     */
    protected function getEtudiantsParClasse()
    {
        return Classe::withCount('etudiants')
            ->orderBy('nom')
            ->get()
            ->mapWithKeys(function($classe) {
                return [$classe->nom => $classe->etudiants_count];
            });
    }
    
    /**
     * Récupère les dernières inscriptions
     */
    protected function getDernieresInscriptions($limit = 5)
    {
        return Inscription::with(['etudiant.user', 'classe'])
            ->latest()
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les dernières notes
     */
    protected function getDernieresNotes($limit = 5)
    {
        return Note::with(['etudiant.user', 'matiere'])
            ->latest('date_evaluation')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les présences récentes
     */
    protected function getPresencesRecentes($limit = 5)
    {
        return Presence::with(['etudiant.user', 'seance.matiere', 'seance.enseignant.user'])
            ->latest()
            ->limit($limit)
            ->get();
    }
}
