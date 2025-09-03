<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Etudiant;
use App\Models\Matiere;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class ClasseController extends Controller
{
    /**
     * Affiche la liste des classes
     */
    public function index()
    {
        $this->authorize('viewAny', Classe::class);
        
        $classes = Classe::withCount(['etudiants', 'matieres'])
            ->latest()
            ->paginate(15);
            
        return view('admin.classes.index', compact('classes'));
    }
    
    /**
     * Affiche le formulaire de création d'une classe
     */
    public function create()
    {
        $this->authorize('create', Classe::class);
        
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.classes.create', compact('enseignants'));
    }
    
    /**
     * Enregistre une nouvelle classe
     */
    public function store(Request $request)
    {
        $this->authorize('create', Classe::class);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:100|unique:classes',
            'niveau' => 'required|string|max:50',
            'annee_scolaire' => 'required|string|max:20',
            'capacite' => 'required|integer|min:1',
            'responsable_id' => 'nullable|exists:enseignants,id',
            'description' => 'nullable|string',
        ]);
        
        try {
            DB::beginTransaction();
            
            $classe = Classe::create($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($classe)
                ->withProperties(['attributes' => $classe->toArray()])
                ->log('Nouvelle classe créée');
            
            DB::commit();
            
            return redirect()
                ->route('admin.classes.show', $classe->id)
                ->with('success', 'Classe créée avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la création de la classe : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la création de la classe.');
        }
    }
    
    /**
     * Affiche les détails d'une classe
     */
    public function show(Classe $classe)
    {
        $this->authorize('view', $classe);
        
        $classe->load(['etudiants.user', 'matieres', 'responsable.user']);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($classe))
            ->where('subject_id', $classe->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.classes.show', compact('classe', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'une classe
     */
    public function edit(Classe $classe)
    {
        $this->authorize('update', $classe);
        
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.classes.edit', compact('classe', 'enseignants'));
    }
    
    /**
     * Met à jour une classe existante
     */
    public function update(Request $request, Classe $classe)
    {
        $this->authorize('update', $classe);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:100|unique:classes,nom,' . $classe->id,
            'niveau' => 'required|string|max:50',
            'annee_scolaire' => 'required|string|max:20',
            'capacite' => 'required|integer|min:1',
            'responsable_id' => 'nullable|exists:enseignants,id',
            'description' => 'nullable|string',
        ]);
        
        try {
            DB::beginTransaction();
            
            $classe->update($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($classe)
                ->withProperties(['attributes' => $classe->getChanges()])
                ->log('Mise à jour de la classe');
            
            DB::commit();
            
            return redirect()
                ->route('admin.classes.show', $classe->id)
                ->with('success', 'Classe mise à jour avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la mise à jour de la classe : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de la classe.');
        }
    }
    
    /**
     * Supprime une classe
     */
    public function destroy(Classe $classe)
    {
        $this->authorize('delete', $classe);
        
        try {
            // Vérifier s'il y a des étudiants ou des matières associées
            if ($classe->etudiants()->exists() || $classe->matieres()->exists()) {
                return redirect()
                    ->back()
                    ->with('error', 'Impossible de supprimer cette classe car elle est associée à des étudiants ou des matières.');
            }
            
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($classe)
                ->log('Suppression de la classe');
            
            $classe->delete();
            
            return redirect()
                ->route('admin.classes.index')
                ->with('success', 'Classe supprimée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de la classe : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de la classe.');
        }
    }
    
    /**
     * Affiche la liste des étudiants d'une classe
     */
    public function etudiants(Classe $classe)
    {
        $this->authorize('view', $classe);
        
        $etudiants = $classe->etudiants()
            ->with('user')
            ->orderBy('nom')
            ->orderBy('prenom')
            ->paginate(20);
            
        return view('admin.classes.etudiants', compact('classe', 'etudiants'));
    }
    
    /**
     * Affiche la liste des matières d'une classe
     */
    public function matieres(Classe $classe)
    {
        $this->authorize('view', $classe);
        
        $matieres = $classe->matieres()
            ->with('enseignants.user')
            ->orderBy('nom')
            ->paginate(15);
            
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.classes.matieres', compact('classe', 'matieres', 'enseignants'));
    }
    
    /**
     * Associe une matière à la classe
     */
    public function attacherMatiere(Request $request, Classe $classe)
    {
        $this->authorize('update', $classe);
        
        $validated = $request->validate([
            'matiere_id' => 'required|exists:matieres,id',
            'enseignant_id' => 'required|exists:enseignants,id',
        ]);
        
        try {
            $classe->matieres()->attach($validated['matiere_id'], [
                'enseignant_id' => $validated['enseignant_id'],
                'annee_scolaire' => $classe->annee_scolaire,
            ]);
            
            return redirect()
                ->route('admin.classes.matieres', $classe->id)
                ->with('success', 'Matière associée à la classe avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'association de la matière : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de l\'association de la matière.');
        }
    }
    
    /**
     * Désassocie une matière de la classe
     */
    public function detacherMatiere(Classe $classe, Matiere $matiere)
    {
        $this->authorize('update', $classe);
        
        try {
            $classe->matieres()->detach($matiere->id);
            
            return redirect()
                ->route('admin.classes.matieres', $classe->id)
                ->with('success', 'Matière désassociée de la classe avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors du détachement de la matière : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors du détachement de la matière.');
        }
    }
}
