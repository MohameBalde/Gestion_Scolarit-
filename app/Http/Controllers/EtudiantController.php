<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Etudiant\DashboardController as EtudiantDashboardController;
use App\Models\Etudiant;
use App\Models\User;
use App\Models\Note;
use App\Models\Presence;
use App\Models\EmploiTemps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class EtudiantController extends Controller
{
    /**
     * Affiche le tableau de bord de l'étudiant
     */
    public function dashboard()
    {
        return app(EtudiantDashboardController::class)->index();
    }
    
    /**
     * Affiche les notes de l'étudiant
     */
    public function notes()
    {
        $etudiant = Auth::user()->etudiant;
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->with('matiere')
            ->latest()
            ->paginate(10);
            
        return view('etudiant.notes', compact('notes'));
    }
    
    /**
     * Affiche les présences de l'étudiant
     * 
     * @deprecated Utiliser \App\Http\Controllers\Etudiant\PresenceController à la place
     */
    public function presences()
    {
        return app(\App\Http\Controllers\Etudiant\PresenceController::class)->index(request());
    }
    
    /**
     * Affiche l'emploi du temps de l'étudiant
     * 
     * @deprecated Utiliser \App\Http\Controllers\Etudiant\EmploiTempsController à la place
     */
    public function emploiTemps()
    {
        return app(\App\Http\Controllers\Etudiant\EmploiTempsController::class)->index(request());
    }
}
