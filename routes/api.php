<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Routes d'authentification
Route::prefix('auth')->group(function () {
    // Inscription publique (désactivée)
    Route::post('/register', [AuthController::class, 'register']);
    
    // Inscription étudiant (accessible par admin/editeur)
    Route::middleware('auth:sanctum')->post('/register/student', [AuthController::class, 'registerStudent']);
    
    // Inscription staff (accessible uniquement par admin)
    Route::middleware('auth:sanctum')->post('/register/staff', [AuthController::class, 'registerStaff']);
    
    // Connexion
    Route::post('/login', [AuthController::class, 'login']);
    
    // Routes protégées
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Routes protégées par authentification
Route::middleware('auth:sanctum')->group(function () {
    // Tableau de bord
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index']);
    
    // Gestion des notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index']);
        Route::post('/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
        Route::post('/{id}/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
        Route::delete('/', [\App\Http\Controllers\NotificationController::class, 'destroyAll']);
        Route::delete('/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy']);
        Route::post('/test', [\App\Http\Controllers\NotificationController::class, 'sendTestNotification']);
    });
    
    // Gestion des audits
    Route::prefix('audits')->group(function () {
        Route::get('/', [\App\Http\Controllers\AuditController::class, 'index']);
        Route::get('/stats', [\App\Http\Controllers\AuditController::class, 'stats']);
        Route::get('/events', [\App\Http\Controllers\AuditController::class, 'getEventTypes']);
        Route::get('/types', [\App\Http\Controllers\AuditController::class, 'getAuditableTypes']);
        Route::get('/{id}', [\App\Http\Controllers\AuditController::class, 'show']);
    });
    
    // Routes de profil utilisateur
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'show']);
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update']);
    Route::post('/profile/photo', [\App\Http\Controllers\ProfileController::class, 'updatePhoto']);
    // Récupérer l'utilisateur connecté
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Routes pour la gestion des utilisateurs
    Route::apiResource('users', \App\Http\Controllers\UserController::class)
        ->except(['create', 'edit']);
        
    // Activation/désactivation d'un utilisateur
    Route::post('/users/{user}/toggle-status', [\App\Http\Controllers\UserController::class, 'toggleStatus'])
        ->name('users.toggle-status');
    
    // Routes pour la gestion des rôles et permissions
    Route::prefix('roles')->group(function () {
        Route::get('/', [\App\Http\Controllers\RoleController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\RoleController::class, 'store']);
        Route::get('/permissions', [\App\Http\Controllers\RoleController::class, 'permissions']);
        Route::get('/{role}', [\App\Http\Controllers\RoleController::class, 'show']);
        Route::put('/{role}', [\App\Http\Controllers\RoleController::class, 'update']);
        Route::delete('/{role}', [\App\Http\Controllers\RoleController::class, 'destroy']);
    });
    
    // Ajoutez ici d'autres routes protégées...
});
