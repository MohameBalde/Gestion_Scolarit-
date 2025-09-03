<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\EmploiTemps;
use App\Models\Matiere;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EmploiTempsController extends Controller
{
    /**
     * Affiche l'emploi du temps de l'étudiant
     */
    public function index()
    {
        $etudiant = auth()->user()->etudiant;
        
        if (!$etudiant) {
            abort(404, 'Profil étudiant non trouvé');
        }
        
        // Récupérer les matières de l'étudiant
        $matieres = Matiere::whereHas('classes', function($query) use ($etudiant) {
            $query->where('classes.id', $etudiant->classe_id);
        })->get();
        
        // Récupérer les enseignants des matières de l'étudiant
        $enseignants = Enseignant::whereHas('matieres', function($query) use ($etudiant) {
            $query->whereHas('classes', function($q) use ($etudiant) {
                $q->where('classes.id', $etudiant->classe_id);
            });
        })->with('user')->get();
        
        // Récupérer l'emploi du temps de la semaine actuelle
        $debutSemaine = now()->startOfWeek();
        $finSemaine = now()->endOfWeek();
        
        $cours = EmploiTemps::where('classe_id', $etudiant->classe_id)
            ->whereBetween('date_seance', [$debutSemaine, $finSemaine])
            ->with(['matiere', 'enseignant.user', 'salle'])
            ->get()
            ->map(function($cours) {
                return [
                    'id' => $cours->id,
                    'title' => $cours->matiere->nom,
                    'start' => $cours->date_seance->format('Y-m-d') . 'T' . $cours->heure_debut,
                    'end' => $cours->date_seance->format('Y-m-d') . 'T' . $cours->heure_fin,
                    'matiere' => $cours->matiere->nom,
                    'enseignant' => $cours->enseignant->user->prenom . ' ' . $cours->enseignant->user->nom,
                    'salle' => $cours->salle ? $cours->salle->nom : null,
                    'description' => $cours->description,
                    'className' => $this->getEventClass($cours->type_seance),
                    'extendedProps' => [
                        'type' => $cours->type_seance,
                        'color' => $this->getEventColor($cours->type_seance)
                    ]
                ];
            });
        
        return view('etudiant.emploi-temps', [
            'matieres' => $matieres,
            'enseignants' => $enseignants,
            'cours' => $cours
        ]);
    }
    
    /**
     * Exporte l'emploi du temps au format PDF
     */
    public function exportPdf()
    {
        // Implémenter l'export PDF
        return response()->json(['message' => 'Fonctionnalité d\'export PDF à implémenter']);
    }
    
    /**
     * Exporte l'emploi du temps au format iCal
     */
    public function exportIcal()
    {
        // Implémenter l'export iCal
        return response()->json(['message' => 'Fonctionnalité d\'export iCal à implémenter']);
    }
    
    /**
     * Retourne la classe CSS en fonction du type de séance
     */
    protected function getEventClass($typeSeance)
    {
        $classes = [
            'cours' => 'bg-primary',
            'td' => 'bg-info',
            'tp' => 'bg-warning',
            'examen' => 'bg-danger',
            'rattrapage' => 'bg-secondary',
            'autre' => 'bg-dark'
        ];
        
        return $classes[strtolower($typeSeance)] ?? 'bg-primary';
    }
    
    /**
     * Retourne la couleur de l'événement en fonction du type de séance
     */
    protected function getEventColor($typeSeance)
    {
        $colors = [
            'cours' => '#4e73df',
            'td' => '#36b9cc',
            'tp' => '#f6c23e',
            'examen' => '#e74a3b',
            'rattrapage' => '#6c757d',
            'autre' => '#5a5c69'
        ];
        
        return $colors[strtolower($typeSeance)] ?? '#4e73df';
    }
}
