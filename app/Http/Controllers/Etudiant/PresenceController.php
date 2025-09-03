<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Presence;
use App\Models\Matiere;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PresenceController extends Controller
{
    /**
     * Affiche la liste des présences de l'étudiant
     */
    public function index(Request $request)
    {
        $etudiant = auth()->user()->etudiant;
        
        if (!$etudiant) {
            abort(404, 'Profil étudiant non trouvé');
        }
        
        // Récupérer les matières de l'étudiant pour les filtres
        $matieres = Matiere::whereHas('classes', function($query) use ($etudiant) {
            $query->where('classes.id', $etudiant->classe_id);
        })->get();
        
        // Construire la requête de base pour les présences
        $query = Presence::where('etudiant_id', $etudiant->id)
            ->with(['seance.matiere', 'seance.enseignant.user', 'seance.salle'])
            ->orderBy('created_at', 'desc');
        
        // Appliquer les filtres
        if ($request->has('matiere') && !empty($request->matiere)) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->where('matiere_id', $request->matiere);
            });
        }
        
        if ($request->has('statut') && !empty($request->statut)) {
            $query->where('statut', $request->statut);
        }
        
        if ($request->has('debut') && !empty($request->debut)) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->where('date_seance', '>=', $request->debut);
            });
        }
        
        if ($request->has('fin') && !empty($request->fin)) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->where('date_seance', '<=', $request->fin);
            });
        }
        
        // Paginer les résultats
        $presences = $query->paginate(15);
        
        // Calculer les statistiques
        $stats = $this->calculateStatistics($etudiant->id, $request);
        
        // Préparer les données pour le calendrier
        $events = [];
        foreach ($presences as $presence) {
            $events[] = [
                'title' => $presence->seance->matiere->nom . ' - ' . ucfirst($presence->statut),
                'start' => $presence->seance->date_seance->format('Y-m-d'),
                'className' => 'fc-event-' . $presence->statut,
                'extendedProps' => [
                    'description' => $this->getEventDescription($presence)
                ]
            ];
        }
        
        // Préparer les données pour le graphique d'évolution
        $chartData = $this->getChartData($etudiant->id);
        
        return view('etudiant.presences.index', array_merge([
            'presences' => $presences,
            'matieres' => $matieres,
            'events' => $events,
            'chartData' => $chartData
        ], $stats));
    }
    
    /**
     * Affiche les détails d'une présence
     */
    public function show($id)
    {
        $presence = Presence::with(['seance.matiere', 'seance.enseignant.user', 'seance.salle'])
            ->where('id', $id)
            ->where('etudiant_id', auth()->user()->etudiant->id)
            ->firstOrFail();
            
        return view('etudiant.presences.show', compact('presence'));
    }
    
    /**
     * Traite la soumission d'un justificatif d'absence
     */
    public function justifier(Request $request, $id)
    {
        $request->validate([
            'commentaire' => 'required|string|max:500',
            'justificatif' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);
        
        $presence = Presence::where('id', $id)
            ->where('etudiant_id', auth()->user()->etudiant->id)
            ->where('statut', 'absent')
            ->firstOrFail();
        
        $presence->statut = 'justifie';
        $presence->commentaire_justificatif = $request->commentaire;
        
        if ($request->hasFile('justificatif')) {
            $path = $request->file('justificatif')->store('justificatifs', 'public');
            $presence->justificatif = $path;
        }
        
        $presence->save();
        
        return redirect()->back()->with('success', 'Votre justification a été enregistrée avec succès.');
    }
    
    /**
     * Exporte les présences au format PDF
     */
    public function exportPdf()
    {
        $etudiant = auth()->user()->etudiant;
        $presences = Presence::where('etudiant_id', $etudiant->id)
            ->with(['seance.matiere', 'seance.enseignant.user'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        $stats = $this->calculateStatistics($etudiant->id);
        
        // TODO: Implémenter l'export PDF
        return response()->json([
            'message' => 'Export PDF à implémenter',
            'presences_count' => $presences->count(),
            'taux_presence' => $stats['tauxPresence']
        ]);
    }
    
    /**
     * Exporte les présences au format iCal
     */
    public function exportIcal()
    {
        $etudiant = auth()->user()->etudiant;
        $presences = Presence::where('etudiant_id', $etudiant->id)
            ->with(['seance.matiere', 'seance.enseignant.user'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        // TODO: Implémenter l'export iCal
        return response()->json([
            'message' => 'Export iCal à implémenter',
            'presences_count' => $presences->count()
        ]);
    }
    
    /**
     * Calcule les statistiques des présences
     */
    protected function calculateStatistics($etudiantId, $filters = [])
    {
        // Requête de base pour les présences
        $query = Presence::where('etudiant_id', $etudiantId);
        
        // Appliquer les filtres
        if (!empty($filters['matiere'])) {
            $query->whereHas('seance', function($q) use ($filters) {
                $q->where('matiere_id', $filters['matiere']);
            });
        }
        
        if (!empty($filters['debut'])) {
            $query->whereHas('seance', function($q) use ($filters) {
                $q->where('date_seance', '>=', $filters['debut']);
            });
        }
        
        if (!empty($filters['fin'])) {
            $query->whereHas('seance', function($q) use ($filters) {
                $q->where('date_seance', '<=', $filters['fin']);
            });
        }
        
        // Compter les présences par statut
        $stats = $query->select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->toArray();
        
        // Calculer le taux de présence
        $totalPresences = array_sum($stats);
        $presentCount = $stats['present'] ?? 0;
        $absentCount = $stats['absent'] ?? 0;
        $retardCount = $stats['retard'] ?? 0;
        $justifieCount = $stats['justifie'] ?? 0;
        
        $tauxPresence = $totalPresences > 0 
            ? round((($presentCount + $retardCount * 0.5) / $totalPresences) * 100, 1) 
            : 0;
        
        return [
            'stats' => [
                'present' => $presentCount,
                'absent' => $absentCount,
                'retard' => $retardCount,
                'justifie' => $justifieCount,
                'total' => $totalPresences,
            ],
            'tauxPresence' => $tauxPresence,
            'present' => $presentCount,
            'absent' => $absentCount,
            'retard' => $retardCount,
            'absentJustifie' => $justifieCount,
        ];
    }
    
    /**
     * Génère la description d'un événement pour le calendrier
     */
    protected function getEventDescription($presence)
    {
        $html = '<div class="text-left">';
        $html .= '<h6 class="font-weight-bold">' . $presence->seance->matiere->nom . '</h6>';
        $html .= '<p class="mb-1"><i class="far fa-calendar-alt mr-2"></i> ' . $presence->seance->date_seance->format('d/m/Y') . '</p>';
        $html .= '<p class="mb-1"><i class="far fa-clock mr-2"></i> ' . $presence->seance->heure_debut . ' - ' . $presence->seance->heure_fin . '</p>';
        $html .= '<p class="mb-1"><i class="fas fa-chalkboard-teacher mr-2"></i> ' . $presence->seance->enseignant->user->prenom . ' ' . $presence->seance->enseignant->user->nom . '</p>';
        
        if ($presence->seance->salle) {
            $html .= '<p class="mb-1"><i class="fas fa-door-open mr-2"></i> ' . $presence->seance->salle->nom . '</p>';
        }
        
        $html .= '<p class="mt-2 mb-0">';
        
        switch ($presence->statut) {
            case 'present':
                $html .= '<span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> Présent</span>';
                break;
                
            case 'absent':
                $html .= '<span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i> Absent';
                if ($presence->justificatif) {
                    $html .= ' <span class="badge badge-secondary">Justifié</span>';
                }
                $html .= '</span>';
                break;
                
            case 'retard':
                $html .= '<span class="badge badge-warning"><i class="fas fa-clock mr-1"></i> Retard';
                if ($presence->duree_retard) {
                    $html .= ' (' . $presence->duree_retard . ' min)';
                }
                $html .= '</span>';
                break;
                
            case 'justifie':
                $html .= '<span class="badge badge-secondary"><i class="fas fa-check-circle mr-1"></i> Absence justifiée</span>';
                break;
        }
        
        if ($presence->commentaire) {
            $html .= '<div class="mt-2"><strong>Commentaire :</strong> ' . e($presence->commentaire) . '</div>';
        }
        
        $html .= '</p>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Prépare les données pour le graphique d'évolution
     */
    protected function getChartData($etudiantId)
    {
        // Récupérer les 6 derniers mois
        $endDate = now();
        $startDate = now()->subMonths(5)->startOfMonth();
        
        // Initialiser les données
        $labels = [];
        $data = [];
        
        // Générer les mois
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            $labels[] = $currentDate->format('M Y');
            $data[$currentDate->format('Y-m')] = [
                'present' => 0,
                'total' => 0
            ];
            $currentDate->addMonth();
        }
        
        // Récupérer les présences par mois
        $presences = Presence::where('etudiant_id', $etudiantId)
            ->whereHas('seance', function($query) use ($startDate, $endDate) {
                $query->whereBetween('date_seance', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ]);
            })
            ->select(
                DB::raw('DATE_FORMAT(seances.date_season, "%Y-%m") as month'),
                'statut',
                DB::raw('COUNT(*) as count')
            )
            ->join('seances', 'presences.seance_id', '=', 'seances.id')
            ->groupBy('month', 'statut')
            ->get();
        
        // Compter les présences par mois
        foreach ($presences as $presence) {
            if (isset($data[$presence->month])) {
                $data[$presence->month]['total'] += $presence->count;
                
                if ($presence->statut === 'present' || $presence->statut === 'retard') {
                    $data[$presence->month]['present'] += $presence->statut === 'retard' 
                        ? $presence->count * 0.5 
                        : $presence->count;
                }
            }
        }
        
        // Calculer les pourcentages
        $percentages = [];
        foreach ($data as $monthData) {
            $percentages[] = $monthData['total'] > 0 
                ? round(($monthData['present'] / $monthData['total']) * 100, 1)
                : 0;
        }
        
        return [
            'labels' => $labels,
            'data' => $percentages
        ];
    }
}
