<?php

namespace App\Http\Controllers;

use App\Models\EmploiTemps;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Salle;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class EmploiTempsController extends Controller
{
    /**
     * Affiche la liste des emplois du temps
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', EmploiTemps::class);
        
        $query = EmploiTemps::with(['classe', 'matiere', 'salle', 'enseignant.user']);
        
        // Filtres
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        
        if ($request->filled('enseignant_id')) {
            $query->where('enseignant_id', $request->enseignant_id);
        }
        
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('date_seance', [
                $request->date_debut,
                $request->date_fin
            ]);
        } else {
            // Par défaut, afficher les séances à venir
            $query->where('date_seance', '>=', now()->startOfDay());
        }
        
        $emploisTemps = $query->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->paginate(20);
            
        $classes = Classe::all();
        $matieres = Matiere::all();
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.emplois-temps.index', compact('emploisTemps', 'classes', 'matieres', 'enseignants'));
    }
    
    /**
     * Affiche le formulaire de création d'un emploi du temps
     */
    public function create()
    {
        $this->authorize('create', EmploiTemps::class);
        
        $classes = Classe::all();
        $matieres = Matiere::all();
        $salles = Salle::where('est_disponible', true)->get();
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.emplois-temps.create', compact('classes', 'matieres', 'salles', 'enseignants'));
    }
    
    /**
     * Enregistre un nouvel emploi du temps
     */
    public function store(Request $request)
    {
        $this->authorize('create', EmploiTemps::class);
        
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'enseignant_id' => 'required|exists:enseignants,id',
            'salle_id' => 'required|exists:salles,id',
            'date_seance' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'type_seance' => 'required|in:cours,td,tp,examen',
            'description' => 'nullable|string',
            'est_valide' => 'boolean',
        ]);
        
        // Vérifier la disponibilité de la salle
        $salleDisponible = !EmploiTemps::where('salle_id', $validated['salle_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $request->id ?? 0)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$salleDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'La salle n\'est pas disponible pour ce créneau horaire.');
        }
        
        // Vérifier la disponibilité de l'enseignant
        $enseignantDisponible = !EmploiTemps::where('enseignant_id', $validated['enseignant_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $request->id ?? 0)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$enseignantDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'L\'enseignant n\'est pas disponible pour ce créneau horaire.');
        }
        
        // Vérifier que la classe n'a pas déjà cours à ce moment-là
        $classeDisponible = !EmploiTemps::where('classe_id', $validated['classe_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $request->id ?? 0)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$classeDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'La classe a déjà un cours prévu à ce créneau horaire.');
        }
        
        try {
            DB::beginTransaction();
            
            $emploiTemps = EmploiTemps::create($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($emploiTemps)
                ->withProperties(['attributes' => $emploiTemps->toArray()])
                ->log('Nouvel emploi du temps créé');
            
            DB::commit();
            
            return redirect()
                ->route('admin.emplois-temps.show', $emploiTemps->id)
                ->with('success', 'Emploi du temps créé avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la création de l\'emploi du temps : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la création de l\'emploi du temps.');
        }
    }
    
    /**
     * Affiche les détails d'un emploi du temps
     */
    public function show(EmploiTemps $emploiTemps)
    {
        $this->authorize('view', $emploiTemps);
        
        $emploiTemps->load(['classe', 'matiere', 'salle', 'enseignant.user']);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($emploiTemps))
            ->where('subject_id', $emploiTemps->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.emplois-temps.show', compact('emploiTemps', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'un emploi du temps
     */
    public function edit(EmploiTemps $emploiTemps)
    {
        $this->authorize('update', $emploiTemps);
        
        $classes = Classe::all();
        $matieres = Matiere::all();
        $salles = Salle::where('est_disponible', true)->get();
        $enseignants = Enseignant::with('user')->get();
        
        return view('admin.emplois-temps.edit', compact('emploiTemps', 'classes', 'matieres', 'salles', 'enseignants'));
    }
    
    /**
     * Met à jour un emploi du temps existant
     */
    public function update(Request $request, EmploiTemps $emploiTemps)
    {
        $this->authorize('update', $emploiTemps);
        
        $validated = $request->validate([
            'classe_id' => 'required|exists:classes,id',
            'matiere_id' => 'required|exists:matieres,id',
            'enseignant_id' => 'required|exists:enseignants,id',
            'salle_id' => 'required|exists:salles,id',
            'date_seance' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'type_seance' => 'required|in:cours,td,tp,examen',
            'description' => 'nullable|string',
            'est_valide' => 'boolean',
        ]);
        
        // Vérifier la disponibilité de la salle (sauf pour cet emploi du temps)
        $salleDisponible = !EmploiTemps::where('salle_id', $validated['salle_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $emploiTemps->id)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$salleDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'La salle n\'est pas disponible pour ce créneau horaire.');
        }
        
        // Vérifier la disponibilité de l'enseignant (sauf pour cet emploi du temps)
        $enseignantDisponible = !EmploiTemps::where('enseignant_id', $validated['enseignant_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $emploiTemps->id)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$enseignantDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'L\'enseignant n\'est pas disponible pour ce créneau horaire.');
        }
        
        // Vérifier que la classe n'a pas déjà cours à ce moment-là (sauf pour cet emploi du temps)
        $classeDisponible = !EmploiTemps::where('classe_id', $validated['classe_id'])
            ->where('date_seance', $validated['date_seance'])
            ->where('id', '!=', $emploiTemps->id)
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        if (!$classeDisponible) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'La classe a déjà un cours prévu à ce créneau horaire.');
        }
        
        try {
            DB::beginTransaction();
            
            $emploiTemps->update($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($emploiTemps)
                ->withProperties(['attributes' => $emploiTemps->getChanges()])
                ->log('Mise à jour de l\'emploi du temps');
            
            DB::commit();
            
            return redirect()
                ->route('admin.emplois-temps.show', $emploiTemps->id)
                ->with('success', 'Emploi du temps mis à jour avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la mise à jour de l\'emploi du temps : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de l\'emploi du temps.');
        }
    }
    
    /**
     * Supprime un emploi du temps
     */
    public function destroy(EmploiTemps $emploiTemps)
    {
        $this->authorize('delete', $emploiTemps);
        
        try {
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($emploiTemps)
                ->log('Suppression de l\'emploi du temps');
            
            $emploiTemps->delete();
            
            return redirect()
                ->route('admin.emplois-temps.index')
                ->with('success', 'Emploi du temps supprimé avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'emploi du temps : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de l\'emploi du temps.');
        }
    }
    
    /**
     * Affiche l'emploi du temps d'une classe
     */
    public function emploiTempsClasse(Classe $classe, Request $request)
    {
        $this->authorize('view', $classe);
        
        $dateDebut = $request->input('date_debut', now()->startOfWeek()->format('Y-m-d'));
        $dateFin = $request->input('date_fin', now()->endOfWeek()->format('Y-m-d'));
        
        $emploisTemps = EmploiTemps::where('classe_id', $classe->id)
            ->with(['matiere', 'salle', 'enseignant.user'])
            ->whereBetween('date_seance', [$dateDebut, $dateFin])
            ->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->get()
            ->groupBy(function($emploi) {
                return $emploi->date_seance->format('Y-m-d');
            });
            
        return view('admin.emplois-temps.classe', compact('classe', 'emploisTemps', 'dateDebut', 'dateFin'));
    }
    
    /**
     * Affiche l'emploi du temps d'un enseignant
     */
    public function emploiTempsEnseignant(Enseignant $enseignant, Request $request)
    {
        $this->authorize('view', $enseignant);
        
        $dateDebut = $request->input('date_debut', now()->startOfWeek()->format('Y-m-d'));
        $dateFin = $request->input('date_fin', now()->endOfWeek()->format('Y-m-d'));
        
        $emploisTemps = EmploiTemps::where('enseignant_id', $enseignant->id)
            ->with(['matiere', 'salle', 'classe'])
            ->whereBetween('date_seance', [$dateDebut, $dateFin])
            ->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->get()
            ->groupBy(function($emploi) {
                return $emploi->date_seance->format('Y-m-d');
            });
            
        return view('admin.emplois-temps.enseignant', compact('enseignant', 'emploisTemps', 'dateDebut', 'dateFin'));
    }
    
    /**
     * Exporte l'emploi du temps au format Excel
     */
    public function export(Request $request)
    {
        $this->authorize('export', EmploiTemps::class);
        
        $query = EmploiTemps::with(['classe', 'matiere', 'salle', 'enseignant.user']);
        
        // Appliquer les filtres
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        
        if ($request->filled('enseignant_id')) {
            $query->where('enseignant_id', $request->enseignant_id);
        }
        
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('date_seance', [
                $request->date_debut,
                $request->date_fin
            ]);
        }
        
        $emploisTemps = $query->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->get();
        
        // Générer le fichier Excel
        return Excel::download(new EmploisTempsExport($emploisTemps), 'emplois_du_temps_' . now()->format('Y-m-d') . '.xlsx');
    }
}
