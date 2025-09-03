<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MatiereController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\SalleController;
use App\Http\Controllers\EtudiantController;
use App\Http\Controllers\EnseignantController;

// Page d'accueil
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Import des contrôleurs d'authentification
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use Illuminate\Support\Facades\Auth;

// Routes d'authentification personnalisées
Route::middleware('guest')->group(function () {
    // Routes de connexion
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    
    // Routes d'inscription
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);
    
    // Routes de réinitialisation de mot de passe (utilisant les contrôleurs par défaut de Laravel)
    Route::get('password/reset', '\App\Http\Controllers\Auth\ForgotPasswordController@showLinkRequestForm')
        ->name('password.request');
    Route::post('password/email', '\App\Http\Controllers\Auth\ForgotPasswordController@sendResetLinkEmail')
        ->name('password.email');
    Route::get('password/reset/{token}', '\App\Http\Controllers\Auth\ResetPasswordController@showResetForm')
        ->name('password.reset');
    Route::post('password/reset', '\App\Http\Controllers\Auth\ResetPasswordController@reset')
        ->name('password.update');
});

// Routes de déconnexion
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// Routes de vérification d'email
Route::middleware(['auth'])->group(function () {
    Route::get('email/verify', [VerificationController::class, 'show'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->name('verification.verify')
        ->middleware(['signed', 'throttle:6,1']);
    Route::post('email/resend', [VerificationController::class, 'resend'])
        ->name('verification.resend')
        ->middleware('throttle:6,1');
});

// Routes de profil utilisateur
Route::middleware(['auth'])->group(function () {
    // Profil utilisateur
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [\App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Mise à jour du mot de passe
    Route::put('password', [\App\Http\Controllers\Auth\PasswordController::class, 'update'])->name('password.update');
});

// Route du tableau de bord
Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])
    ->name('dashboard');

// Routes protégées par authentification et vérification d'email
Route::middleware(['auth', 'verified'])->group(function () {
    // Tableau de bord étudiant
    Route::prefix('etudiant')->name('etudiant.')->middleware(['role:etudiant'])->group(function () {
        Route::get('/dashboard', [EtudiantController::class, 'dashboard'])->name('dashboard');
        
        // Gestion des notes
        Route::prefix('notes')->name('notes.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Etudiant\NoteController::class, 'index'])->name('index');
            Route::get('/{note}', [\App\Http\Controllers\Etudiant\NoteController::class, 'show'])->name('show');
            Route::get('/export/pdf', [\App\Http\Controllers\Etudiant\NoteController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/excel', [\App\Http\Controllers\Etudiant\NoteController::class, 'exportExcel'])->name('export.excel');
        });
        
        // Gestion des présences
        Route::prefix('presences')->name('presences.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Etudiant\PresenceController::class, 'index'])->name('index');
            Route::get('/{presence}', [\App\Http\Controllers\Etudiant\PresenceController::class, 'show'])->name('show');
            Route::post('/{presence}/justifier', [\App\Http\Controllers\Etudiant\PresenceController::class, 'justifier'])->name('justifier');
            Route::get('/export/pdf', [\App\Http\Controllers\Etudiant\PresenceController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export/ical', [\App\Http\Controllers\Etudiant\PresenceController::class, 'exportIcal'])->name('export.ical');
        });
        
        // Emploi du temps
        Route::prefix('emploi-temps')->name('emploi-temps.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Etudiant\EmploiTempsController::class, 'index'])->name('index');
            Route::get('/export-pdf', [\App\Http\Controllers\Etudiant\EmploiTempsController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/export-ical', [\App\Http\Controllers\Etudiant\EmploiTempsController::class, 'exportIcal'])->name('export.ical');
        });
    });

    // Tableau de bord employé (éditeur)
    Route::prefix('employe')->name('employe.')->middleware(['role:editeur'])->group(function () {
        // Tableau de bord
        Route::get('/dashboard', [\App\Http\Controllers\Employe\DashboardController::class, 'index'])->name('dashboard');
        
        // Export des statistiques
        Route::get('/export/statistiques', [\App\Http\Controllers\Employe\DashboardController::class, 'exportStatistiques'])->name('export.statistiques');
        
        // Gestion des étudiants
        Route::resource('etudiants', \App\Http\Controllers\EtudiantController::class)->except(['edit', 'update', 'destroy']);
        
        // Gestion des présences
        Route::resource('presences', \App\Http\Controllers\PresenceController::class)->except(['edit', 'update', 'destroy']);
        Route::get('presences/saisie-groupe/{classe}/{matiere?}', [\App\Http\Controllers\PresenceController::class, 'saisieGroupe'])->name('presences.saisie-groupe');
        Route::post('presences/saisie-groupe/{classe}/{matiere}', [\App\Http\Controllers\PresenceController::class, 'storeGroupe'])->name('presences.store-groupe');
    });

    // Tableau de bord enseignant
    Route::prefix('enseignant')->name('enseignant.')->middleware(['role:enseignant'])->group(function () {
        Route::get('/dashboard', [EnseignantController::class, 'dashboard'])->name('dashboard');
        Route::get('/classes', [EnseignantController::class, 'classes'])->name('classes');
        Route::get('/classes/{classe}', [EnseignantController::class, 'classeEtudiants'])->name('classes.etudiants');
        Route::get('/classes/{classe}/matieres/{matiere}/notes', [EnseignantController::class, 'saisieNotes'])->name('classes.matieres.notes');
        Route::post('/classes/{classe}/matieres/{matiere}/notes', [EnseignantController::class, 'storeNotes'])->name('classes.matieres.notes.store');
        Route::get('/classes/{classe}/matieres/{matiere}/presences', [EnseignantController::class, 'saisiePresences'])->name('classes.matieres.presences');
        Route::post('/classes/{classe}/matieres/{matiere}/presences', [EnseignantController::class, 'storePresences'])->name('classes.matieres.presences.store');
        Route::get('/emploi-temps', [EnseignantController::class, 'emploiTemps'])->name('emploi-temps');
    });

    // Tableau de bord administrateur
    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        // Tableau de bord
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        
        // Export des statistiques
        Route::get('/export/statistiques', [\App\Http\Controllers\Admin\DashboardController::class, 'exportStatistiques'])->name('export.statistiques');
        // Gestion des utilisateurs et rôles
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::resource('users', UserController::class);
        
        // Gestion des classes
        Route::resource('classes', ClasseController::class);
        Route::get('classes/{classe}/etudiants', [ClasseController::class, 'etudiants'])->name('classes.etudiants');
        Route::get('classes/{classe}/matieres', [ClasseController::class, 'matieres'])->name('classes.matieres');
        Route::post('classes/{classe}/matieres/attacher', [ClasseController::class, 'attacherMatiere'])->name('classes.matieres.attacher');
        Route::delete('classes/{classe}/matieres/{matiere}', [ClasseController::class, 'detacherMatiere'])->name('classes.matieres.detacher');
        
        // Gestion des matières
        Route::resource('matieres', MatiereController::class);
        
        // Gestion des notes
        Route::resource('notes', NoteController::class);
        Route::get('notes/export', [NoteController::class, 'export'])->name('notes.export');
        
        // Gestion des présences
        Route::resource('presences', PresenceController::class);
        Route::get('presences/saisie-groupe/{classe}/{matiere?}', [PresenceController::class, 'saisieGroupe'])->name('presences.saisie-groupe');
        Route::post('presences/saisie-groupe/{classe}/{matiere}', [PresenceController::class, 'storeGroupe'])->name('presences.store-groupe');
        Route::get('presences/export', [PresenceController::class, 'export'])->name('presences.export');
        
        // Gestion des salles
        Route::resource('salles', SalleController::class);
        Route::get('salles/{salle}/emploi-temps', [SalleController::class, 'emploiTemps'])->name('salles.emploi-temps');
        Route::get('salles/disponibilite/verifier', [SalleController::class, 'verifierDisponibilite'])->name('salles.verifier-disponibilite');
        Route::get('salles/disponibles', [SalleController::class, 'sallesDisponibles'])->name('salles.disponibles');
        
        // Gestion des emplois du temps
        Route::resource('emplois-temps', \App\Http\Controllers\EmploiTempsController::class)->except(['show']);
        Route::get('emplois-temps/classe/{classe}', [\App\Http\Controllers\EmploiTempsController::class, 'emploiTempsClasse'])->name('emplois-temps.classe');
        Route::get('emplois-temps/enseignant/{enseignant}', [\App\Http\Controllers\EmploiTempsController::class, 'emploiTempsEnseignant'])->name('emplois-temps.enseignant');
        Route::get('emplois-temps/export', [\App\Http\Controllers\EmploiTempsController::class, 'export'])->name('emplois-temps.export');
        
        // Autres routes d'administration
        Route::get('/settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings');
        Route::post('/settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
    });
    
    // Routes communes à plusieurs rôles
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password');
});
