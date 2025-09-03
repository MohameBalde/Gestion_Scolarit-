<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Presence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Affiche le tableau de bord employé (éditeur)
     */
    public function index()
    {
        $stats = [
            'total_etudiants' => Etudiant::count(),
            'etudiants_actifs' => Etudiant::whereHas('user', function($query) {
                $query->where('actif', true);
            })->count(),
            'total_enseignants' => Enseignant::count(),
            'total_matieres' => Matiere::count(),
            'taux_presence' => $this->getTauxPresenceGlobal(),
            'moyenne_generale' => $this->getMoyenneGlobale(),
            'etudiants_par_classe' => $this->getEtudiantsParClasse(),
            'dernieres_inscriptions' => $this->getDernieresInscriptions(5),
            'presences_recentes' => $this->getPresencesRecentes(5),
        ];
        
        return view('employe.dashboard', $stats);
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
     * Récupère les présences récentes
     */
    protected function getPresencesRecentes($limit = 5)
    {
        return Presence::with(['etudiant.user', 'seance.matiere', 'seance.enseignant.user'])
            ->latest()
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les statistiques des présences
     */
    protected function getStatsPresences()
    {
        $startDate = now()->subDays(30);
        
        $presences = Presence::where('created_at', '>=', $startDate)
            ->select(
                'statut',
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('statut')
            ->pluck('count', 'statut')
            ->toArray();
            
        $total = array_sum($presences);
        
        return [
            'present' => $presences['present'] ?? 0,
            'absent_non_justifie' => ($presences['absent'] ?? 0) - ($presences['absent_justifie'] ?? 0),
            'absent_justifie' => $presences['absent_justifie'] ?? 0,
            'retard' => $presences['retard'] ?? 0,
            'total' => $total
        ];
    }
}
