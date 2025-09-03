<?php

namespace App\Http\Controllers\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\Matiere;
use App\Models\Classe;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NoteController extends Controller
{
    /**
     * Affiche la liste des notes de l'étudiant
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
        
        // Construire la requête de base pour les notes
        $query = Note::where('etudiant_id', $etudiant->id)
            ->with(['matiere', 'evaluateur'])
            ->orderBy('date_evaluation', 'desc');
        
        // Appliquer les filtres
        if ($request->has('matiere') && !empty($request->matiere)) {
            $query->where('matiere_id', $request->matiere);
        }
        
        if ($request->has('type') && !empty($request->type)) {
            $query->where('type', $request->type);
        }
        
        if ($request->has('periode') && !empty($request->periode)) {
            $this->applyPeriodeFilter($query, $request->periode);
        }
        
        // Paginer les résultats
        $notes = $query->paginate(10);
        
        // Calculer les statistiques
        $stats = $this->calculateStatistics($etudiant->id);
        
        return view('etudiant.notes.index', array_merge([
            'notes' => $notes,
            'matieres' => $matieres,
        ], $stats));
    }
    
    /**
     * Affiche les détails d'une note
     */
    public function show($id)
    {
        $note = Note::with(['matiere', 'evaluateur'])
            ->where('id', $id)
            ->where('etudiant_id', auth()->user()->etudiant->id)
            ->firstOrFail();
            
        return view('etudiant.notes.show', compact('note'));
    }
    
    /**
     * Exporte les notes au format PDF
     */
    public function exportPdf()
    {
        $etudiant = auth()->user()->etudiant;
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->with('matiere')
            ->orderBy('date_evaluation', 'desc')
            ->get();
            
        $stats = $this->calculateStatistics($etudiant->id);
        
        // TODO: Implémenter l'export PDF
        return response()->json([
            'message' => 'Export PDF à implémenter',
            'notes_count' => $notes->count(),
            'moyenne' => $stats['moyenneGenerale']
        ]);
    }
    
    /**
     * Exporte les notes au format Excel
     */
    public function exportExcel()
    {
        $etudiant = auth()->user()->etudiant;
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->with('matiere')
            ->orderBy('date_evaluation', 'desc')
            ->get();
            
        // TODO: Implémenter l'export Excel
        return response()->json([
            'message' => 'Export Excel à implémenter',
            'notes_count' => $notes->count()
        ]);
    }
    
    /**
     * Calcule les statistiques des notes de l'étudiant
     */
    protected function calculateStatistics($etudiantId)
    {
        // Moyenne générale
        $moyenneGenerale = Note::where('etudiant_id', $etudiantId)
            ->select(DB::raw('AVG(valeur) as moyenne'))
            ->value('moyenne') ?? 0;
            
        // Meilleure note
        $meilleureNote = Note::where('etudiant_id', $etudiantId)
            ->with('matiere')
            ->orderBy('valeur', 'desc')
            ->first();
            
        // Moyenne de la classe (simplifiée)
        $moyenneClasse = Note::whereHas('etudiant', function($query) use ($etudiantId) {
                $etudiant = \App\Models\Etudiant::find($etudiantId);
                $query->where('classe_id', $etudiant->classe_id);
            })
            ->select(DB::raw('AVG(valeur) as moyenne'))
            ->value('moyenne') ?? 0;
            
        // Rang dans la classe (simplifié)
        $rang = 1;
        $effectif = 0;
        
        return [
            'moyenneGenerale' => $moyenneGenerale,
            'meilleureNote' => $meilleureNote,
            'moyenneClasse' => $moyenneClasse,
            'rang' => $rang,
            'effectif' => $effectif
        ];
    }
    
    /**
     * Applique un filtre de période à la requête
     */
    protected function applyPeriodeFilter($query, $periode)
    {
        $now = now();
        
        switch ($periode) {
            case 'trimestre1':
                $debut = $now->copy()->startOfYear();
                $fin = $debut->copy()->addMonths(3);
                break;
                
            case 'trimestre2':
                $debut = $now->copy()->startOfYear()->addMonths(3);
                $fin = $debut->copy()->addMonths(3);
                break;
                
            case 'trimestre3':
                $debut = $now->copy()->startOfYear()->addMonths(6);
                $fin = $debut->copy()->addMonths(3);
                break;
                
            case 'semestre1':
                $debut = $now->copy()->startOfYear();
                $fin = $debut->copy()->addMonths(6);
                break;
                
            case 'semestre2':
                $debut = $now->copy()->startOfYear()->addMonths(6);
                $fin = $now->copy()->endOfYear();
                break;
                
            case 'annuel':
                $debut = $now->copy()->startOfYear();
                $fin = $now->copy()->endOfYear();
                break;
                
            default:
                return;
        }
        
        $query->whereBetween('date_evaluation', [$debut, $fin]);
    }
}
