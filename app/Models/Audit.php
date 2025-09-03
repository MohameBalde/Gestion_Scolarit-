<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Audit extends Model
{
    /**
     * Les attributs qui sont mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'url',
        'ip_address',
        'user_agent',
    ];

    /**
     * Les attributs qui doivent être castés.
     *
     * @var array
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec l'utilisateur qui a effectué l'action
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withDefault([
            'name' => 'Système',
        ]);
    }

    /**
     * Relation polymorphe avec le modèle audité
     */
    public function auditable()
    {
        return $this->morphTo();
    }

    /**
     * Enregistre une nouvelle entrée d'audit
     *
     * @param  mixed  $model
     * @param  string  $event
     * @param  array  $oldValues
     * @param  array  $newValues
     * @param  int|null  $userId
     * @return \App\Models\Audit
     */
    public static function log($model, $event, $oldValues = [], $newValues = [], $userId = null)
    {
        $userId = $userId ?? auth()->id();
        
        return static::create([
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Filtre les audits par type d'événement
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $event
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForEvent($query, $event)
    {
        return $query->where('event', $event);
    }

    /**
     * Filtre les audits par type de modèle
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForType($query, $type)
    {
        return $query->where('auditable_type', $type);
    }

    /**
     * Filtre les audits par utilisateur
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int  $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Formate les valeurs pour l'affichage
     *
     * @param  array|null  $values
     * @return string
     */
    public function formatValues($values)
    {
        if (empty($values)) {
            return 'Aucune donnée';
        }

        return collect($values)
            ->map(function ($value, $key) {
                return "<strong>{$key}:</strong> " . (is_array($value) ? json_encode($value) : $value);
            })
            ->implode('<br>');
    }
}
