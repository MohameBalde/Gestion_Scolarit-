<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Etudiant;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Presence;
use App\Models\Inscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Récupère les statistiques du tableau de bord en fonction du rôle de l'utilisateur
     */
    public function index()
    {
        $user = auth()->user();
        
        if ($user->isAdmin()) {
            return $this->adminDashboard();
        } elseif ($user->isEditeur()) {
            return $this->editeurDashboard();
        } elseif ($user->isEnseignant()) {
            return $this->enseignantDashboard($user);
        } elseif ($user->isEtudiant()) {
            return $this->etudiantDashboard($user);
        }
        
        return response()->json(['message' => 'Accès non autorisé'], 403);
    }
    
    /**
     * Tableau de bord administrateur
     */
    protected function adminDashboard()
    {
        $stats = [
            'total_etudiants' => Etudiant::count(),
            'total_enseignants' => Enseignant::count(),
            'total_matieres' => Matiere::count(),
            'total_utilisateurs' => User::count(),
            'etudiants_par_classe' => $this->getEtudiantsParClasse(),
            'dernieres_inscriptions' => Inscription::with(['etudiant', 'classe'])
                ->latest()
                ->take(5)
                ->get(),
        ];
        
        return response()->json($stats);
    }
    
    /**
     * Tableau de bord éditeur
     */
    protected function editeurDashboard()
    {
        $stats = [
            'total_etudiants' => Etudiant::count(),
            'etudiants_actifs' => Etudiant::whereHas('user', function($query) {
                $query->where('actif', true);
            })->count(),
            'dernieres_inscriptions' => Inscription::with(['etudiant', 'classe'])
                ->latest()
                ->take(5)
                ->get(),
            'etudiants_par_classe' => $this->getEtudiantsParClasse(),
        ];
        
        return response()->json($stats);
    }
    
    /**
     * Tableau de bord enseignant
     */
    protected function enseignantDashboard($user)
    {
        $enseignant = $user->enseignant;
        
        if (!$enseignant) {
            return response()->json(['message' => 'Profil enseignant non trouvé'], 404);
        }
        
        $matieres = $enseignant->matieres()->with('classe')->get();
        
        $stats = [
            'matieres' => $matieres,
            'total_etudiants' => $this->getTotalEtudiantsParEnseignant($enseignant->id),
            'prochain_cours' => $this->getProchainCours($enseignant->id),
            'notes_recentes' => $this->getNotesRecentes($enseignant->id, 5),
            'presences_du_jour' => $this->getPresencesDuJour($enseignant->id),
        ];
        
        return response()->json($stats);
    }
    
    /**
     * Tableau de bord étudiant
     */
    protected function etudiantDashboard($user)
    {
        $etudiant = $user->etudiant;
        
        if (!$etudiant) {
            return response()->json(['message' => 'Profil étudiant non trouvé'], 404);
        }
        
        $inscription = $etudiant->inscriptions()->with('classe')->latest()->first();
        
        $stats = [
            'classe_actuelle' => $inscription ? $inscription->classe : null,
            'moyenne_generale' => $this->getMoyenneGenerale($etudiant->id),
            'dernieres_notes' => $this->getDernieresNotes($etudiant->id, 5),
            'prochains_cours' => $this->getProchainsCours($etudiant->id, 3),
            'presences_recentes' => $this->getPresencesRecentes($etudiant->id, 5),
        ];
        
        return response()->json($stats);
    }
    
    /**
     * Récupère le nombre d'étudiants par classe
     */
    protected function getEtudiantsParClasse()
    {
        return DB::table('inscriptions')
            ->join('classes', 'inscriptions.classe_id', '=', 'classes.id')
            ->select(
                'classes.nom as classe',
                DB::raw('COUNT(inscriptions.etudiant_id) as nombre_etudiants')
            )
            ->groupBy('classes.nom')
            ->get();
    }
    
    /**
     * Récupère le nombre total d'étudiants par enseignant
     */
    protected function getTotalEtudiantsParEnseignant($enseignantId)
    {
        return DB::table('matiere_classe')
            ->join('matieres', 'matiere_classe.matiere_id', '=', 'matieres.id')
            ->join('inscriptions', 'matiere_classe.classe_id', '=', 'inscriptions.classe_id')
            ->where('matieres.enseignant_id', $enseignantId)
            ->distinct('inscriptions.etudiant_id')
            ->count('inscriptions.etudiant_id');
    }
    
    /**
     * Récupère le prochain cours d'un enseignant
     */
    protected function getProchainCours($enseignantId)
    {
        return DB::table('emploi_temps')
            ->join('matieres', 'emploi_temps.matiere_id', '=', 'matieres.id')
            ->join('classes', 'emploi_temps.classe_id', '=', 'classes.id')
            ->select(
                'matieres.nom as matiere',
                'classes.nom as classe',
                'emploi_temps.jour',
                'emploi_temps.debut',
                'emploi_temps.fin',
                'emploi_temps.salle'
            )
            ->where('matieres.enseignant_id', $enseignantId)
            ->where('emploi_temps.jour', '>=', now()->toDateString())
            ->where('emploi_temps.debut', '>=', now()->toTimeString())
            ->orderBy('emploi_temps.jour')
            ->orderBy('emploi_temps.debut')
            ->first();
    }
    
    /**
     * Récupère les prochains cours d'un étudiant
     */
    protected function getProchainsCours($etudiantId, $limit = 3)
    {
        return DB::table('inscriptions')
            ->join('classes', 'inscriptions.classe_id', '=', 'classes.id')
            ->join('matiere_classe', 'classes.id', '=', 'matiere_classe.classe_id')
            ->join('matieres', 'matiere_classe.matiere_id', '=', 'matieres.id')
            ->join('emploi_temps', function($join) {
                $join->on('matieres.id', '=', 'emploi_temps.matiere_id')
                     ->on('classes.id', '=', 'emploi_temps.classe_id');
            })
            ->select(
                'matieres.nom as matiere',
                'classes.nom as classe',
                'emploi_temps.jour',
                'emploi_temps.debut',
                'emploi_temps.fin',
                'emploi_temps.salle',
                'matieres.enseignant_id'
            )
            ->where('inscriptions.etudiant_id', $etudiantId)
            ->where('emploi_temps.jour', '>=', now()->toDateString())
            ->where('emploi_temps.debut', '>=', now()->toTimeString())
            ->orderBy('emploi_temps.jour')
            ->orderBy('emploi_temps.debut')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les notes récentes d'un enseignant
     */
    protected function getNotesRecentes($enseignantId, $limit = 5)
    {
        return Note::with(['etudiant', 'matiere'])
            ->whereHas('matiere', function($query) use ($enseignantId) {
                $query->where('enseignant_id', $enseignantId);
            })
            ->latest()
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les dernières notes d'un étudiant
     */
    protected function getDernieresNotes($etudiantId, $limit = 5)
    {
        return Note::with('matiere')
            ->where('etudiant_id', $etudiantId)
            ->latest()
            ->limit($limit)
            ->get();
    }
    
    /**
     * Calcule la moyenne générale d'un étudiant
     */
    protected function getMoyenneGenerale($etudiantId)
    {
        return Note::where('etudiant_id', $etudiantId)
            ->avg('valeur');
    }
    
    /**
     * Récupère les présences du jour pour un enseignant
     */
    protected function getPresencesDuJour($enseignantId)
    {
        return Presence::with(['etudiant', 'matiere'])
            ->whereHas('matiere', function($query) use ($enseignantId) {
                $query->where('enseignant_id', $enseignantId);
            })
            ->whereDate('date', now()->toDateString())
            ->get();
    }
    
    /**
     * Récupère les présences récentes d'un étudiant
     */
    protected function getPresencesRecentes($etudiantId, $limit = 5)
    {
        return Presence::with('matiere')
            ->where('etudiant_id', $etudiantId)
            ->latest('date')
            ->limit($limit)
            ->get();
    }
}
