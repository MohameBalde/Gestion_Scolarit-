<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Audit;
use Illuminate\Support\Facades\Auth;

class LogUserActivity
{
    /**
     * Les méthodes HTTP à enregistrer
     *
     * @var array
     */
    protected $methods = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Les chemins à exclure du logging
     *
     * @var array
     */
    protected $except = [
        'admin/audit-logs*',
        'api/notifications*',
        'broadcasting/auth',
        'sanctum/csrf-cookie',
        'telescope*',
        'horizon*',
        '_debugbar*',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Si la méthode n'est pas à logger, on passe à la requête suivante
        if (!$this->shouldLog($request)) {
            return $next($request);
        }

        // On récupère la réponse
        $response = $next($request);

        // On enregistre l'activité après la réponse pour avoir le code de statut
        $this->logActivity($request, $response);

        return $response;
    }

    /**
     * Vérifie si la requête doit être enregistrée
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function shouldLog($request)
    {
        // On ne logue que les méthodes spécifiées
        if (!in_array($request->method(), $this->methods)) {
            return false;
        }

        // On vérifie si le chemin est dans les exclusions
        foreach ($this->except as $except) {
            if ($request->is($except)) {
                return false;
            }
        }

        // On ne logue que les requêtes authentifiées
        return Auth::check();
    }

    /**
     * Enregistre l'activité de l'utilisateur
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Http\Response  $response
     * @return void
     */
    protected function logActivity($request, $response)
    {
        try {
            $user = $request->user();
            $route = $request->route();
            $status = $response->getStatusCode();

            // On ne logue que les réponses réussies (2xx) ou les erreurs client (4xx)
            if ($status >= 300 && $status < 400) {
                return;
            }

            // On détermine le type d'événement en fonction de la méthode HTTP
            $event = $this->getEventFromMethod($request->method());
            
            // On récupère le modèle concerné si possible
            $model = $this->getModelFromRequest($request);
            
            // Données à enregistrer
            $data = [
                'user_id' => $user->id,
                'event' => $event,
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status_code' => $status,
                'route_name' => $route ? $route->getName() : null,
                'route_action' => $route ? $route->getActionName() : null,
                'parameters' => $route ? $route->parameters() : [],
                'request_data' => $this->getRequestData($request),
            ];

            // Si on a un modèle, on l'ajoute aux données
            if ($model) {
                $data['auditable_type'] = get_class($model);
                $data['auditable_id'] = $model->id;
                
                // Pour les mises à jour, on enregistre les anciennes et nouvelles valeurs
                if (in_array($event, ['updated', 'deleted', 'restored'])) {
                    $data['old_values'] = $model->getOriginal();
                    
                    if ($event !== 'deleted') {
                        $data['new_values'] = $model->getAttributes();
                    }
                }
            }

            // On enregistre l'audit
            Audit::create($data);
            
        } catch (\Exception $e) {
            // On log l'erreur mais on ne bloque pas l'application
            \Log::error('Erreur lors de l\'enregistrement de l\'audit: ' . $e->getMessage());
        }
    }

    /**
     * Détermine le type d'événement à partir de la méthode HTTP
     *
     * @param  string  $method
     * @return string
     */
    protected function getEventFromMethod($method)
    {
        switch ($method) {
            case 'POST':
                return 'created';
            case 'PUT':
            case 'PATCH':
                return 'updated';
            case 'DELETE':
                return 'deleted';
            default:
                return 'accessed';
        }
    }

    /**
     * Récupère le modèle concerné par la requête si possible
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    protected function getModelFromRequest($request)
    {
        $route = $request->route();
        
        if (!$route) {
            return null;
        }

        // On essaie de trouver un modèle dans les paramètres de la route
        foreach ($route->parameters() as $parameter) {
            if (is_object($parameter) && method_exists($parameter, 'getKey')) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * Nettoie et récupère les données de la requête
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function getRequestData($request)
    {
        $data = $request->all();
        
        // On supprime les données sensibles
        $hidden = [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'api_token',
            'remember_token',
            '_token',
            '_method',
            '_previous',
        ];

        foreach ($hidden as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = '********';
            }
        }

        return $data;
    }
}
