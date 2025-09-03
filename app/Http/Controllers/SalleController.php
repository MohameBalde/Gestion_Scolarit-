<?php

namespace App\Http\Controllers;

use App\Models\Salle;
use App\Models\EmploiTemps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class SalleController extends Controller
{
    /**
     * Affiche la liste des salles
     */
    public function index()
    {
        $this->authorize('viewAny', Salle::class);
        
        $salles = Salle::withCount('emploisDuTemps')
            ->latest()
            ->paginate(15);
            
        return view('admin.salles.index', compact('salles'));
    }
    
    /**
     * Affiche le formulaire de création d'une salle
     */
    public function create()
    {
        $this->authorize('create', Salle::class);
        
        return view('admin.salles.create');
    }
    
    /**
     * Enregistre une nouvelle salle
     */
    public function store(Request $request)
    {
        $this->authorize('create', Salle::class);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:50|unique:salles',
            'capacite' => 'required|integer|min:1',
            'batiment' => 'required|string|max:50',
            'etage' => 'required|integer|min:-2|max:20',
            'equipements' => 'nullable|array',
            'equipements.*' => 'string|max:50',
            'est_disponible' => 'boolean',
            'description' => 'nullable|string',
        ]);
        
        try {
            DB::beginTransaction();
            
            $salle = Salle::create($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($salle)
                ->withProperties(['attributes' => $salle->toArray()])
                ->log('Nouvelle salle créée');
            
            DB::commit();
            
            return redirect()
                ->route('admin.salles.show', $salle->id)
                ->with('success', 'Salle créée avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la création de la salle : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la création de la salle.');
        }
    }
    
    /**
     * Affiche les détails d'une salle
     */
    public function show(Salle $salle)
    {
        $this->authorize('view', $salle);
        
        // Récupérer l'emploi du temps de la salle
        $emploisDuTemps = $salle->emploisDuTemps()
            ->with(['seance.matiere', 'seance.classe', 'enseignant.user'])
            ->whereDate('date_seance', '>=', now()->startOfDay())
            ->orderBy('date_seance')
            ->paginate(10);
        
        // Récupérer les activités récentes
        $recentActivities = Activity::where('subject_type', get_class($salle))
            ->where('subject_id', $salle->id)
            ->latest()
            ->take(10)
            ->get();
            
        return view('admin.salles.show', compact('salle', 'emploisDuTemps', 'recentActivities'));
    }
    
    /**
     * Affiche le formulaire de modification d'une salle
     */
    public function edit(Salle $salle)
    {
        $this->authorize('update', $salle);
        
        return view('admin.salles.edit', compact('salle'));
    }
    
    /**
     * Met à jour une salle existante
     */
    public function update(Request $request, Salle $salle)
    {
        $this->authorize('update', $salle);
        
        $validated = $request->validate([
            'nom' => 'required|string|max:50|unique:salles,nom,' . $salle->id,
            'capacite' => 'required|integer|min:1',
            'batiment' => 'required|string|max:50',
            'etage' => 'required|integer|min:-2|max:20',
            'equipements' => 'nullable|array',
            'equipements.*' => 'string|max:50',
            'est_disponible' => 'boolean',
            'description' => 'nullable|string',
        ]);
        
        try {
            DB::beginTransaction();
            
            $salle->update($validated);
            
            // Enregistrement de l'activité
            activity()
                ->causedBy(auth()->user())
                ->performedOn($salle)
                ->withProperties(['attributes' => $salle->getChanges()])
                ->log('Mise à jour de la salle');
            
            DB::commit();
            
            return redirect()
                ->route('admin.salles.show', $salle->id)
                ->with('success', 'Salle mise à jour avec succès.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la mise à jour de la salle : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Une erreur est survenue lors de la mise à jour de la salle.');
        }
    }
    
    /**
     * Supprime une salle
     */
    public function destroy(Salle $salle)
    {
        $this->authorize('delete', $salle);
        
        try {
            // Vérifier s'il y a des emplois du temps associés
            if ($salle->emploisDuTemps()->exists()) {
                return redirect()
                    ->back()
                    ->with('error', 'Impossible de supprimer cette salle car elle est associée à des emplois du temps.');
            }
            
            // Enregistrement de l'activité avant suppression
            activity()
                ->causedBy(auth()->user())
                ->performedOn($salle)
                ->log('Suppression de la salle');
            
            $salle->delete();
            
            return redirect()
                ->route('admin.salles.index')
                ->with('success', 'Salle supprimée avec succès.');
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de la salle : ' . $e->getMessage());
            
            return redirect()
                ->back()
                ->with('error', 'Une erreur est survenue lors de la suppression de la salle.');
        }
    }
    
    /**
     * Affiche l'emploi du temps d'une salle
     */
    public function emploiTemps(Salle $salle, Request $request)
    {
        $this->authorize('view', $salle);
        
        $dateDebut = $request->input('date_debut', now()->startOfWeek()->format('Y-m-d'));
        $dateFin = $request->input('date_fin', now()->endOfWeek()->format('Y-m-d'));
        
        $emploisDuTemps = $salle->emploisDuTemps()
            ->with(['seance.matiere', 'seance.classe', 'enseignant.user'])
            ->whereBetween('date_seance', [$dateDebut, $dateFin])
            ->orderBy('date_seance')
            ->orderBy('heure_debut')
            ->get()
            ->groupBy(function($emploi) {
                return $emploi->date_seance->format('Y-m-d');
            });
            
        return view('admin.salles.emploi-temps', compact('salle', 'emploisDuTemps', 'dateDebut', 'dateFin'));
    }
    
    /**
     * Vérifie la disponibilité d'une salle
     */
    public function verifierDisponibilite(Request $request)
    {
        $this->authorize('viewAny', Salle::class);
        
        $validated = $request->validate([
            'salle_id' => 'required|exists:salles,id',
            'date_seance' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'exclure_emploi_id' => 'nullable|exists:emploi_du_temps,id',
        ]);
        
        $salle = Salle::findOrFail($validated['salle_id']);
        
        // Vérifier si la salle est disponible
        $estDisponible = !$salle->emploisDuTemps()
            ->where('id', '!=', $validated['exclure_emploi_id'] ?? 0)
            ->where('date_seance', $validated['date_seance'])
            ->where(function($query) use ($validated) {
                $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                      ->orWhere(function($q) use ($validated) {
                          $q->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                      });
            })
            ->exists();
            
        return response()->json([
            'disponible' => $estDisponible,
            'message' => $estDisponible 
                ? 'La salle est disponible pour ce créneau.' 
                : 'La salle n\'est pas disponible pour ce créneau.'
        ]);
    }
    
    /**
     * Liste des salles disponibles pour un créneau donné
     */
    public function sallesDisponibles(Request $request)
    {
        $this->authorize('viewAny', Salle::class);
        
        $validated = $request->validate([
            'date_seance' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
            'capacite_min' => 'nullable|integer|min:1',
        ]);
        
        // Récupérer toutes les salles qui répondent aux critères de capacité
        $query = Salle::where('est_disponible', true);
        
        if (!empty($validated['capacite_min'])) {
            $query->where('capacite', '>=', $validated['capacite_min']);
        }
        
        $salles = $query->get();
        
        // Filtrer les salles disponibles
        $sallesDisponibles = $salles->filter(function($salle) use ($validated) {
            return !$salle->emploisDuTemps()
                ->where('date_seance', $validated['date_seance'])
                ->where(function($query) use ($validated) {
                    $query->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                          ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                          ->orWhere(function($q) use ($validated) {
                              $q->where('heure_debut', '<=', $validated['heure_debut'])
                                ->where('heure_fin', '>=', $validated['heure_fin']);
                          });
                })
                ->exists();
        });
        
        return response()->json([
            'salles' => $sallesDisponibles->values(),
            'count' => $sallesDisponibles->count(),
        ]);
    }
}
