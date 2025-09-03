<?php

namespace App\Http\Controllers;

use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\Presence;
use App\Models\EmploiTemps;
use App\Models\Classe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class EnseignantController extends Controller
{
    /**
     * Affiche le tableau de bord de l'enseignant
     */
    public function dashboard()
    {
        $user = Auth::user();
        $enseignant = $user->enseignant;
        
        // Récupérer les matières enseignées
        $matieres = $enseignant->matieres()->with('classe')->get();
        
        // Récupérer les prochains cours
        $prochainsCours = EmploiTemps::where('enseignant_id', $enseignant->id)
            ->whereDate('date_seance', '>=', now())
            ->orderBy('date_seance')
            ->take(5)
            ->get();
            
        return view('enseignant.dashboard', compact('enseignant', 'matieres', 'prochainsCours'));
    }
    
    /**
     * Affiche la liste des classes de l'enseignant
     */
    public function classes()
    {
        $enseignant = Auth::user()->enseignant;
        $classes = $enseignant->classes()->with(['etudiants', 'matieres'])->get();
        
        return view('enseignant.classes', compact('classes'));
    }
    
    /**
     * Affiche les étudiants d'une classe
     */
    public function classeEtudiants(Classe $classe)
    {
        $this->authorize('view-classe', $classe);
        
        $etudiants = $classe->etudiants()->with('user')->get();
        
        return view('enseignant.classe-etudiants', compact('classe', 'etudiants'));
    }
    
    /**
     * Affiche le formulaire de saisie des notes
     */
    public function saisieNotes(Classe $classe, Matiere $matiere)
    {
        $this->authorize('teach-matiere', [$classe, $matiere]);
        
        $etudiants = $classe->etudiants()->with(['notes' => function($q) use ($matiere) {
            $q->where('matiere_id', $matiere->id);
        }])->get();
        
        return view('enseignant.saisie-notes', compact('classe', 'matiere', 'etudiants'));
    }
    
    /**
     * Enregistre les notes des étudiants
     */
    public function storeNotes(Request $request, Classe $classe, Matiere $matiere)
    {
        $this->authorize('teach-matiere', [$classe, $matiere]);
        
        $validated = $request->validate([
            'notes.*.etudiant_id' => 'required|exists:etudiants,id',
            'notes.*.valeur' => 'nullable|numeric|between:0,20',
            'notes.*.type' => 'required|in:devoir,examen,partiel',
            'notes.*.date_evaluation' => 'required|date',
        ]);
        
        foreach ($validated['notes'] as $noteData) {
            if (isset($noteData['valeur'])) {
                Note::updateOrCreate(
                    [
                        'etudiant_id' => $noteData['etudiant_id'],
                        'matiere_id' => $matiere->id,
                        'type' => $noteData['type'],
                    ],
                    [
                        'valeur' => $noteData['valeur'],
                        'date_evaluation' => $noteData['date_evaluation'],
                        'enseignant_id' => Auth::user()->enseignant->id,
                    ]
                );
            }
        }
        
        return redirect()->back()->with('success', 'Les notes ont été enregistrées avec succès.');
    }
    
    /**
     * Affiche le formulaire de saisie des présences
     */
    public function saisiePresences(Classe $classe, Matiere $matiere)
    {
        $this->authorize('teach-matiere', [$classe, $matiere]);
        
        $seances = $matiere->seances()
            ->where('date_seance', '>=', now()->startOfDay())
            ->orderBy('date_seance')
            ->get();
            
        $etudiants = $classe->etudiants()->with(['presences' => function($q) use ($matiere) {
            $q->whereHas('seance', function($q) use ($matiere) {
                $q->where('matiere_id', $matiere->id);
            });
        }])->get();
        
        return view('enseignant.saisie-presences', compact('classe', 'matiere', 'seances', 'etudiants'));
    }
    
    /**
     * Enregistre les présences des étudiants
     */
    public function storePresences(Request $request, Classe $classe, Matiere $matiere)
    {
        $this->authorize('teach-matiere', [$classe, $matiere]);
        
        $validated = $request->validate([
            'seance_id' => 'required|exists:seances,id',
            'presences' => 'required|array',
            'presences.*.etudiant_id' => 'required|exists:etudiants,id',
            'presences.*.present' => 'required|boolean',
            'presences.*.commentaire' => 'nullable|string|max:255',
        ]);
        
        foreach ($validated['presences'] as $presenceData) {
            Presence::updateOrCreate(
                [
                    'seance_id' => $validated['seance_id'],
                    'etudiant_id' => $presenceData['etudiant_id'],
                ],
                [
                    'present' => $presenceData['present'],
                    'commentaire' => $presenceData['commentaire'] ?? null,
                    'saisie_par' => Auth::id(),
                ]
            );
        }
        
        return redirect()->back()->with('success', 'Les présences ont été enregistrées avec succès.');
    }
    
    /**
     * Affiche l'emploi du temps de l'enseignant
     */
    public function emploiTemps()
    {
        $enseignant = Auth::user()->enseignant;
        
        $emploiTemps = EmploiTemps::where('enseignant_id', $enseignant->id)
            ->with(['seance', 'matiere', 'salle', 'classe'])
            ->orderBy('jour_semaine')
            ->orderBy('heure_debut')
            ->get()
            ->groupBy('jour_semaine');
            
        return view('enseignant.emploi-temps', compact('emploiTemps'));
    }
}
