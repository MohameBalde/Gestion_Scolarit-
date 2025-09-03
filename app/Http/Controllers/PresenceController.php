<?php

namespace App\Http\Controllers;

use App\Models\Presence;
use App\Models\Seance;
use App\Models\Etudiant;
use App\Models\Classe;
use App\Models\Matiere;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class PresenceController extends Controller
{
    /**
     * Affiche la liste des présences
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Presence::class);
        
        $query = Presence::with(['etudiant.user', 'seance.matiere', 'seance.classe']);
        
        // Filtres
        if ($request->filled('etudiant_id')) {
            $query->where('etudiant_id', $request->etudiant_id);
        }
        
        if ($request->filled('seance_id')) {
            $query->where('seance_id', $request->seance_id);
        }
        
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->whereBetween('date_seance', [
                    $request->date_debut,
                    $request->date_fin
                ]);
            });
        }
        
        $presences = $query->latest()->paginate(20);
        $etudiants = Etudiant::with('user')->get();
        $seances = Seance::with(['matiere', 'classe'])->get();
        
        return view('admin.presences.index', compact('presences', 'etudiants', 'seances'));
    }
    
    /**
     * Affiche le formulaire de création d'une présence
     */
    public function create()
    {
        $this->authorize('create', Presence::class);
        
        $etudiants = Etudiant::with('user')->get();
        $seances = Seance::with(['matiere', 'classe'])->get();
        
        return view('admin.presences.create', compact('etudiants', 'seances'));
    }
    
    /**
     * Enregistre une nouvelle présence
     */
    public function store(Request $request)
    {
        $this->authorize('create', Presence::class);
        
        $validated = $request->validate([
            'etudiant_id' => 'required|exists:etudiants,id',
            'seance_id' => 'required|exists:seances,id',
            'present' => 'required|boolean',
            'commentaire' => 'nullable|string|max:255',
        ]);
        
        try {
            $presence = Presence::create([
                'etudiant_id' => $validated['etudiant_id'],
                'seance_id' => $validated['seance_id'],
                'present' => $validated['present'],
                'commentaire' => $validated['commentaire'] ?? null,
                'saisie_par' => auth()->id(),
            ]);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($presence)
                ->withProperties(['attributes' => $presence->toArray()])
                ->log('Nouvelle présence enregistrée');
            
            return redirect()
                ->route('admin.presences.show', $presence->id)
                ->with('success', 'Présence enregistrée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'enregistrement de la présence : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de l\'enregistrement de la présence.');
        }
    }
    
    /**
     * Affiche les détails d'une présence
     */
    public function show(Presence $presence)
    {
        $this->authorize('view', $presence);
        
        $presence->load(['etudiant.user', 'seance.matiere', 'seance.classe', 'saisiePar']);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($presence))
            ->where('subject_id', $presence->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.presences.show', compact('presence', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'une présence
     */
    public function edit(Presence $presence)
    {
        $this->authorize('update', $presence);
        
        $etudiants = Etudiant::with('user')->get();
        $seances = Seance::with(['matiere', 'classe'])->get();
        
        return view('admin.presences.edit', compact('presence', 'etudiants', 'seances'));
    }
    
    /**
     * Met à jour une présence existante
     */
    public function update(Request $request, Presence $presence)
    {
        $this->authorize('update', $presence);
        
        $validated = $request->validate([
            'etudiant_id' => 'required|exists:etudiants,id',
            'seance_id' => 'required|exists:seances,id',
            'present' => 'required|boolean',
            'commentaire' => 'nullable|string|max:255',
        ]);
        
        try {
            $presence->update([
                'etudiant_id' => $validated['etudiant_id'],
                'seance_id' => $validated['seance_id'],
                'present' => $validated['present'],
                'commentaire' => $validated['commentaire'] ?? null,
                'saisie_par' => auth()->id(),
            ]);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($presence)
                ->withProperties(['attributes' => $presence->getChanges()])
                ->log('Mise à jour de la présence');
            
            return redirect()
                ->route('admin.presences.show', $presence->id)
                ->with('success', 'Présence mise à jour avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de la présence : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de la présence.');
        }
    }
    
    /**
     * Supprime une présence
     */
    public function destroy(Presence $presence)
    {
        $this->authorize('delete', $presence);
        
        try {
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($presence)
                ->log('Suppression de la présence');
            
            $presence->delete();
            
            return redirect()
                ->route('admin.presences.index')
                ->with('success', 'Présence supprimée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de la présence : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de la présence.');
        }
    }
    
    /**
     * Affiche le formulaire de saisie groupée des présences
     */
    public function saisieGroupe(Classe $classe, Matiere $matiere = null)
    {
        $this->authorize('create', Presence::class);
        
        // Si aucune matière n'est spécifiée, utiliser la première matière de la classe
        if (!$matiere) {
            $matiere = $classe->matieres()->firstOrFail();
        }
        
        $etudiants = $classe->etudiants()->with('user')->get();
        $seances = $matiere->seances()
            ->where('date_seance', '>=', now()->startOfDay())
            ->orderBy('date_seance')
            ->get();
        
        $matieres = $classe->matieres;
        
        return view('admin.presences.saisie-groupe', compact('classe', 'matiere', 'matieres', 'etudiants', 'seances'));
    }
    
    /**
     * Enregistre les présences en groupe
     */
    public function storeGroupe(Request $request, Classe $classe, Matiere $matiere)
    {
        $this->authorize('create', Presence::class);
        
        $validated = $request->validate([
            'seance_id' => 'required|exists:seances,id',
            'presences' => 'required|array',
            'presences.*.etudiant_id' => 'required|exists:etudiants,id',
            'presences.*.present' => 'required|boolean',
            'presences.*.commentaire' => 'nullable|string|max:255',
        ]);
        
        try {
            DB::beginTransaction();
            
            foreach ($validated['presences'] as $presenceData) {
                Presence::updateOrCreate(
                    [
                        'seance_id' => $validated['seance_id'],
                        'etudiant_id' => $presenceData['etudiant_id'],
                    ],
                    [
                        'present' => $presenceData['present'],
                        'commentaire' => $presenceData['commentaire'] ?? null,
                        'saisie_par' => auth()->id(),
                    ]
                );
            }
            
            DB::commit();
            
            return redirect()
                ->route('admin.presences.saisie-groupe', [$classe->id, $matiere->id])
                ->with('success', 'Présences enregistrées avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de l\'enregistrement des présences : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de l\'enregistrement des présences.');
        }
    }
    
    /**
     * Exporte les présences au format Excel
     */
    public function export(Request $request)
    {
        $this->authorize('export', Presence::class);
        
        $query = Presence::with(['etudiant.user', 'seance.matiere', 'seance.classe']);
        
        // Appliquer les filtres
        if ($request->filled('classe_id')) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->where('classe_id', $request->classe_id);
            });
        }
        
        if ($request->filled('matiere_id')) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->where('matiere_id', $request->matiere_id);
            });
        }
        
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereHas('seance', function($q) use ($request) {
                $q->whereBetween('date_seance', [
                    $request->date_debut,
                    $request->date_fin
                ]);
            });
        }
        
        $presences = $query->get();
        
        // Générer le fichier Excel
        return Excel::download(new PresencesExport($presences), 'presences_export_' . now()->format('Y-m-d') . '.xlsx');
    }
}
