<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    /**
     * Affiche la liste des audits avec filtrage
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = Audit::with(['user' => function($q) {
            $q->select('id', 'name', 'email');
        }])->latest();

        // Filtrage par type d'événement
        if ($request->has('event')) {
            $query->where('event', $request->event);
        }

        // Filtrage par type de modèle
        if ($request->has('type')) {
            $query->where('auditable_type', 'LIKE', '%' . $request->type . '%');
        }

        // Filtrage par utilisateur
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filtrage par date
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Recherche par mot-clé
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('event', 'LIKE', "%{$search}%")
                  ->orWhere('auditable_type', 'LIKE', "%{$search}%")
                  ->orWhere('ip_address', 'LIKE', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $audits = $query->paginate($perPage);

        return response()->json([
            'data' => $audits->items(),
            'pagination' => [
                'total' => $audits->total(),
                'per_page' => $audits->perPage(),
                'current_page' => $audits->currentPage(),
                'last_page' => $audits->lastPage(),
            ]
        ]);
    }

    /**
     * Affiche les statistiques des audits
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats()
    {
        // Statistiques par événement
        $events = Audit::select('event', DB::raw('count(*) as total'))
            ->groupBy('event')
            ->orderBy('total', 'desc')
            ->get();

        // Statistiques par type de modèle
        $types = Audit::select('auditable_type', DB::raw('count(*) as total'))
            ->groupBy('auditable_type')
            ->orderBy('total', 'desc')
            ->get();

        // Activité récente (7 derniers jours)
        $recentActivity = Audit::select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as total'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Utilisateurs les plus actifs
        $activeUsers = User::select('users.id', 'users.name', 'users.email', DB::raw('count(audits.id) as total'))
            ->leftJoin('audits', 'users.id', '=', 'audits.user_id')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();

        return response()->json([
            'events' => $events,
            'types' => $types,
            'recent_activity' => $recentActivity,
            'active_users' => $activeUsers,
        ]);
    }

    /**
     * Affiche les détails d'un audit spécifique
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $audit = Audit::with(['user' => function($q) {
            $q->select('id', 'name', 'email');
        }])->findOrFail($id);

        // Si le modèle audité existe toujours, on le récupère
        if ($audit->auditable_type && $audit->auditable_id) {
            $modelClass = $audit->auditable_type;
            if (class_exists($modelClass)) {
                $model = $modelClass::withTrashed()->find($audit->auditable_id);
                $audit->auditable = $model;
            }
        }

        return response()->json($audit);
    }

    /**
     * Récupère les types d'événements uniques
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEventTypes()
    {
        $types = Audit::select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return response()->json($types);
    }

    /**
     * Récupère les types de modèles uniques
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAuditableTypes()
    {
        $types = Audit::select('auditable_type')
            ->distinct()
            ->orderBy('auditable_type')
            ->pluck('auditable_type')
            ->map(function($type) {
                return class_basename($type);
            });

        return response()->json($types);
    }
}
