<?php

namespace App\Http\Controllers;

use App\Models\Matiere;
use App\Models\Classe;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class MatiereController extends Controller
{
    /**
     * Affiche la liste des matières
     */
    public function index()
    {
        $this->authorize('viewAny', Matiere::class);
        
        $matieres = Matiere::with(['classe', 'enseignants'])
            ->latest()
            ->paginate(15);
            
        return view('admin.matieres.index', compact('matieres'));
    }
    
    /**
     * Affiche le formulaire de création d'une matière
     */
    public function create()
    {
        $this->authorize('create', Matiere::class);
        
        $classes = Classe::all();
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.matieres.create', compact('classes', 'enseignants'));
    }
    
    /**
     * Enregistre une nouvelle matière
     */
    public function store(Request $request)
    {
        $this->authorize('create', Matiere::class);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:matieres',
            'description' => 'nullable|string',
            'coefficient' => 'required|numeric|min:1|max:10',
            'classe_id' => 'required|exists:classes,id',
            'enseignants' => 'required|array',
            'enseignants.*' => 'exists:enseignants,id',
        ]);
        
        try {
            DB::beginTransaction();
            
            $matiere = Matiere::create([
                'nom' => $validated['nom'],
                'code' => $validated['code'],
                'description' => $validated['description'] ?? null,
                'coefficient' => $validated['coefficient'],
                'classe_id' => $validated['classe_id'],
            ]);
            
            // Attacher les enseignants à la matière
            $matiere->enseignants()->attach($validated['enseignants']);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($matiere)
                ->withProperties(['attributes' => $matiere->toArray()])
                ->log('Nouvelle matière créée');
            
            DB::commit();
            
            return redirect()
                ->route('admin.matieres.show', $matiere->id)
                ->with('success', 'Matière créée avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la création de la matière : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la création de la matière.');
        }
    }
    
    /**
     * Affiche les détails d'une matière
     */
    public function show(Matiere $matiere)
    {
        $this->authorize('view', $matiere);
        
        $matiere->load(['classe', 'enseignants.user', 'seances']);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($matiere))
            ->where('subject_id', $matiere->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.matieres.show', compact('matiere', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'une matière
     */
    public function edit(Matiere $matiere)
    {
        $this->authorize('update', $matiere);
        
        $classes = Classe::all();
        $enseignants = Enseignant::with('user')->get();
        $matiere->load('enseignants');
        
        return view('admin.matieres.edit', compact('matiere', 'classes', 'enseignants'));
    }
    
    /**
     * Met à jour une matière existante
     */
    public function update(Request $request, Matiere $matiere)
    {
        $this->authorize('update', $matiere);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:matieres,code,' . $matiere->id,
            'description' => 'nullable|string',
            'coefficient' => 'required|numeric|min:1|max:10',
            'classe_id' => 'required|exists:classes,id',
            'enseignants' => 'required|array',
            'enseignants.*' => 'exists:enseignants,id',
        ]);
        
        try {
            DB::beginTransaction();
            
            $matiere->update([
                'nom' => $validated['nom'],
                'code' => $validated['code'],
                'description' => $validated['description'] ?? null,
                'coefficient' => $validated['coefficient'],
                'classe_id' => $validated['classe_id'],
            ]);
            
            // Synchroniser les enseignants de la matière
            $matiere->enseignants()->sync($validated['enseignants']);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($matiere)
                ->withProperties(['attributes' => $matiere->getChanges()])
                ->log('Mise à jour de la matière');
            
            DB::commit();
            
            return redirect()
                ->route('admin.matieres.show', $matiere->id)
                ->with('success', 'Matière mise à jour avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la mise à jour de la matière : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de la matière.');
        }
    }
    
    /**
     * Supprime une matière
     */
    public function destroy(Matiere $matiere)
    {
        $this->authorize('delete', $matiere);
        
        try {
            // Vérifier s'il y a des notes ou des présences associées
            if ($matiere->notes()->exists() || $matiere->seances()->exists()) {
                return redirect()
                    ->back()
                    ->with('error', 'Impossible de supprimer cette matière car elle est associée à des notes ou des séances.');
            }
            
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($matiere)
                ->log('Suppression de la matière');
            
            // Détacher les enseignants
            $matiere->enseignants()->detach();
            
            // Supprimer la matière
            $matiere->delete();
            
            return redirect()
                ->route('admin.matieres.index')
                ->with('success', 'Matière supprimée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de la matière : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de la matière.');
        }
    }
}
