<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Matiere;
use App\Models\Etudiant;
use App\Models\Classe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class NoteController extends Controller
{
    /**
     * Affiche la liste des notes
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Note::class);
        
        $query = Note::with(['etudiant.user', 'matiere', 'enseignant.user']);
        
        // Filtres
        if ($request->filled('etudiant_id')) {
            $query->where('etudiant_id', $request->etudiant_id);
        }
        
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('date_evaluation', [
                $request->date_debut,
                $request->date_fin
            ]);
        }
        
        $notes = $query->latest()->paginate(20);
        $matieres = Matiere::all();
        $etudiants = Etudiant::with('user')->get();
        
        return view('admin.notes.index', compact('notes', 'matieres', 'etudiants'));
    }
    
    /**
     * Affiche le formulaire de création d'une note
     */
    public function create()
    {
        $this->authorize('create', Note::class);
        
        $etudiants = Etudiant::with('user')->get();
        $matieres = Matiere::all();
        
        return view('admin.notes.create', compact('etudiants', 'matieres'));
    }
    
    /**
     * Enregistre une nouvelle note
     */
    public function store(Request $request)
    {
        $this->authorize('create', Note::class);
        
        $validated = $request->validate([
            'etudiant_id' => 'required|exists:etudiants,id',
            'matiere_id' => 'required|exists:matieres,id',
            'valeur' => 'required|numeric|between:0,20',
            'type' => 'required|in:devoir,examen,partiel',
            'date_evaluation' => 'required|date',
            'commentaire' => 'nullable|string|max:255',
        ]);
        
        try {
            $note = Note::create([
                'etudiant_id' => $validated['etudiant_id'],
                'matiere_id' => $validated['matiere_id'],
                'enseignant_id' => auth()->user()->enseignant->id,
                'valeur' => $validated['valeur'],
                'type' => $validated['type'],
                'date_evaluation' => $validated['date_evaluation'],
                'commentaire' => $validated['commentaire'] ?? null,
            ]);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($note)
                ->withProperties(['attributes' => $note->toArray()])
                ->log('Nouvelle note ajoutée');
            
            return redirect()
                ->route('admin.notes.show', $note->id)
                ->with('success', 'Note enregistrée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'enregistrement de la note : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de l\'enregistrement de la note.');
        }
    }
    
    /**
     * Affiche les détails d'une note
     */
    public function show(Note $note)
    {
        $this->authorize('view', $note);
        
        $note->load(['etudiant.user', 'matiere', 'enseignant.user']);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($note))
            ->where('subject_id', $note->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.notes.show', compact('note', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'une note
     */
    public function edit(Note $note)
    {
        $this->authorize('update', $note);
        
        $etudiants = Etudiant::with('user')->get();
        $matieres = Matiere::all();
        
        return view('admin.notes.edit', compact('note', 'etudiants', 'matieres'));
    }
    
    /**
     * Met à jour une note existante
     */
    public function update(Request $request, Note $note)
    {
        $this->authorize('update', $note);
        
        $validated = $request->validate([
            'etudiant_id' => 'required|exists:etudiants,id',
            'matiere_id' => 'required|exists:matieres,id',
            'valeur' => 'required|numeric|between:0,20',
            'type' => 'required|in:devoir,examen,partiel',
            'date_evaluation' => 'required|date',
            'commentaire' => 'nullable|string|max:255',
        ]);
        
        try {
            $note->update([
                'etudiant_id' => $validated['etudiant_id'],
                'matiere_id' => $validated['matiere_id'],
                'valeur' => $validated['valeur'],
                'type' => $validated['type'],
                'date_evaluation' => $validated['date_evaluation'],
                'commentaire' => $validated['commentaire'] ?? null,
            ]);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($note)
                ->withProperties(['attributes' => $note->getChanges()])
                ->log('Mise à jour de la note');
            
            return redirect()
                ->route('admin.notes.show', $note->id)
                ->with('success', 'Note mise à jour avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de la note : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de la note.');
        }
    }
    
    /**
     * Supprime une note
     */
    public function destroy(Note $note)
    {
        $this->authorize('delete', $note);
        
        try {
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($note)
                ->log('Suppression de la note');
            
            $note->delete();
            
            return redirect()
                ->route('admin.notes.index')
                ->with('success', 'Note supprimée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de la note : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de la note.');
        }
    }
    
    /**
     * Exporte les notes au format Excel
     */
    public function export(Request $request)
    {
        $this->authorize('export', Note::class);
        
        $query = Note::with(['etudiant.user', 'matiere', 'enseignant.user']);
        
        // Appliquer les filtres
        if ($request->filled('classe_id')) {
            $query->whereHas('etudiant', function($q) use ($request) {
                $q->where('classe_id', $request->classe_id);
            });
        }
        
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        
        $notes = $query->get();
        
        // Générer le fichier Excel
        return Excel::download(new NotesExport($notes), 'notes_export_' . now()->format('Y-m-d') . '.xlsx');
    }
}
