<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\DatabaseNotification as AppNotification;

class NotificationController extends Controller
{
    /**
     * Récupère les notifications de l'utilisateur connecté
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $unreadOnly = $request->query('unread', false);
        
        $query = $user->notifications();
        
        if ($unreadOnly) {
            $query->whereNull('read_at');
        }
        
        $notifications = $query->latest()->paginate(15);
        
        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications->count(),
        ]);
    }
    
    /**
     * Marque toutes les notifications comme lues
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAllAsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        
        return response()->json([
            'message' => 'Toutes les notifications ont été marquées comme lues',
            'unread_count' => 0,
        ]);
    }
    
    /**
     * Marque une notification spécifique comme lue
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsRead($id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->first();
        
        if (!$notification) {
            return response()->json([
                'message' => 'Notification non trouvée',
            ], 404);
        }
        
        $notification->markAsRead();
        
        return response()->json([
            'message' => 'Notification marquée comme lue',
            'notification' => $notification,
            'unread_count' => Auth::user()->unreadNotifications->count(),
        ]);
    }
    
    /**
     * Supprime toutes les notifications
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroyAll(Request $request)
    {
        $request->user()->notifications()->delete();
        
        return response()->json([
            'message' => 'Toutes les notifications ont été supprimées',
        ]);
    }
    
    /**
     * Supprime une notification spécifique
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $deleted = Auth::user()->notifications()->where('id', $id)->delete();
        
        if (!$deleted) {
            return response()->json([
                'message' => 'Notification non trouvée',
            ], 404);
        }
        
        return response()->json([
            'message' => 'Notification supprimée avec succès',
            'unread_count' => Auth::user()->unreadNotifications->count(),
        ]);
    }
    
    /**
     * Envoie une notification de test
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendTestNotification(Request $request)
    {
        $user = $request->user();
        
        $user->notify(new AppNotification(
            'Notification de test',
            'Ceci est une notification de test pour vérifier que tout fonctionne correctement.',
            'success',
            '/dashboard',
            ['test' => true]
        ));
        
        return response()->json([
            'message' => 'Notification de test envoyée avec succès',
        ]);
    }
}
