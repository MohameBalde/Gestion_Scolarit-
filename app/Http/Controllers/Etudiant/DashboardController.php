<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\EmploiTemps;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Presence;
use App\Models\Seance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Affiche le tableau de bord de l'étudiant
     */
    public function index()
    {
        $etudiant = auth()->user()->etudiant;
        
        if (!$etudiant) {
            abort(404, 'Profil étudiant non trouvé');
        }
        
        // Récupération de la classe actuelle
        $classeActuelle = $this->getClasseActuelle($etudiant->id);
        
        // Récupération de la moyenne générale
        $moyenneGenerale = $this->getMoyenneGenerale($etudiant->id);
        
        // Récupération des dernières notes
        $dernieresNotes = $this->getDernieresNotes($etudiant->id, 5);
        
        // Récupération des prochains cours
        $prochainCours = $this->getProchainCours($etudiant->id);
        $prochainsCours = $this->getProchainsCours($etudiant->id, 5);
        
        // Récupération des présences récentes
        $dernieresPresences = $this->getPresencesRecentes($etudiant->id, 5);
        
        // Statistiques de présence
        $statsPresences = $this->getStatsPresences($etudiant->id);
        $tauxPresence = $this->getTauxPresence($etudiant->id);
        
        // Données pour le graphique d'évolution des notes
        $evolutionNotes = $this->getEvolutionNotes($etudiant->id);
        
        return view('etudiant.dashboard', [
            'classeActuelle' => $classeActuelle,
            'moyenneGenerale' => $moyenneGenerale,
            'dernieresNotes' => $dernieresNotes,
            'prochainCours' => $prochainCours,
            'prochainsCours' => $prochainsCours,
            'dernieresPresences' => $dernieresPresences,
            'tauxPresence' => $tauxPresence,
            'statsPresences' => $statsPresences,
            'evolutionNotes' => $evolutionNotes,
        ]);
    }
    
    /**
     * Récupère la classe actuelle de l'étudiant
     */
    protected function getClasseActuelle($etudiantId)
    {
        return Inscription::where('etudiant_id', $etudiantId)
            ->with('classe')
            ->latest()
            ->first()
            ->classe ?? null;
    }
    
    /**
     * Récupère la moyenne générale de l'étudiant
     */
    protected function getMoyenneGenerale($etudiantId)
    {
        return Note::where('etudiant_id', $etudiantId)
            ->select(DB::raw('AVG(valeur) as moyenne'))
            ->value('moyenne') ?? 0;
    }
    
    /**
     * Récupère les dernières notes de l'étudiant
     */
    protected function getDernieresNotes($etudiantId, $limit = 5)
    {
        return Note::where('etudiant_id', $etudiantId)
            ->with('matiere')
            ->orderBy('date_evaluation', 'desc')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère le prochain cours de l'étudiant
     */
    protected function getProchainCours($etudiantId)
    {
        $now = now();
        
        return EmploiTemps::whereHas('classe.etudiants', function($query) use ($etudiantId) {
                $query->where('etudiants.id', $etudiantId);
            })
            ->with(['matiere', 'enseignant.user', 'salle'])
            ->where('jour_semaine', '>=', $now->format('Y-m-d'))
            ->where('heure_debut', '>=', $now->format('H:i:s'))
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->first();
    }
    
    /**
     * Récupère les prochains cours de l'étudiant
     */
    protected function getProchainsCours($etudiantId, $limit = 5)
    {
        $now = now();
        
        return EmploiTemps::whereHas('classe.etudiants', function($query) use ($etudiantId) {
                $query->where('etudiants.id', $etudiantId);
            })
            ->with(['matiere', 'enseignant.user', 'salle'])
            ->where('jour_semaine', '>=', $now->format('Y-m-d'))
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Récupère les présences récentes de l'étudiant
     */
    protected function getPresencesRecentes($etudiantId, $limit = 5)
    {
        return Presence::where('etudiant_id', $etudiantId)
            ->with(['seance.matiere', 'seance.enseignant.user'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
    
    /**
     * Calcule les statistiques de présence de l'étudiant
     */
    protected function getStatsPresences($etudiantId, $days = 30)
    {
        $startDate = now()->subDays($days);
        
        $presences = Presence::where('etudiant_id', $etudiantId)
            ->whereHas('seance', function($query) use ($startDate) {
                $query->where('date_seance', '>=', $startDate);
            })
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
            'absent_non_justifie' => $presences['absent'] ?? 0 - ($presences['absent_justifie'] ?? 0),
            'absent_justifie' => $presences['absent_justifie'] ?? 0,
            'retard' => $presences['retard'] ?? 0,
            'total' => $total
        ];
    }
    
    /**
     * Calcule le taux de présence de l'étudiant
     */
    protected function getTauxPresence($etudiantId, $days = 30)
    {
        $startDate = now()->subDays($days);
        
        $totalSeances = Seance::whereHas('presences', function($query) use ($etudiantId) {
                $query->where('etudiant_id', $etudiantId);
            })
            ->where('date_seance', '>=', $startDate)
            ->count();
            
        $presences = Presence::where('etudiant_id', $etudiantId)
            ->whereIn('statut', ['present', 'retard'])
            ->whereHas('seance', function($query) use ($startDate) {
                $query->where('date_seance', '>=', $startDate);
            })
            ->count();
            
        return $totalSeances > 0 ? round(($presences / $totalSeances) * 100, 1) : 100;
    }
    
    /**
     * Récupère les données pour le graphique d'évolution des notes
     */
    protected function getEvolutionNotes($etudiantId, $limit = 10)
    {
        $notes = Note::where('etudiant_id', $etudiantId)
            ->with('matiere')
            ->orderBy('date_evaluation')
            ->limit($limit)
            ->get();
            
        $labels = [];
        $data = [];
        
        foreach ($notes as $note) {
            $labels[] = $note->matiere->nom . ' (' . $note->date_evaluation->format('d/m/Y') . ')';
            $data[] = $note->valeur;
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
}
