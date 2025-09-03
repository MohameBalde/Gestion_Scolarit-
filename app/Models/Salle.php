<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $fillable = [
        'nom',
        'capacite',
        'type',
        'batiment',
        'etage',
        'equipements',
        'disponible',
        'description'
    ];

    protected $casts = [
        'capacite' => 'integer',
        'disponible' => 'boolean',
    ];

    // Constantes pour les types de salles
    public const TYPE_AMPHI = 'Amphithéâtre';
    public const TYPE_TD = 'Salle de TD';
    public const TYPE_TP = 'Salle de TP';
    public const TYPE_REUNION = 'Salle de réunion';
    public const TYPE_AUTRE = 'Autre';

    // Relations
    public function emploisDuTemps(): HasMany
    {
        return $this->hasMany(EmploiTemps::class);
    }

    // Scopes
    public function scopeDisponible($query)
    {
        return $query->where('disponible', true);
    }

    public function scopeIndisponible($query)
    {
        return $query->where('disponible', false);
    }

    public function scopePourType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopePourBatiment($query, $batiment)
    {
        return $query->where('batiment', $batiment);
    }

    public function scopePourEtage($query, $etage)
    {
        return $query->where('etage', $etage);
    }

    public function scopeAvecCapaciteMin($query, $capacite)
    {
        return $query->where('capacite', '>=', $capacite);
    }

    // Méthodes utilitaires
    public function rendreDisponible(): bool
    {
        $this->disponible = true;
        return $this->save();
    }

    public function rendreIndisponible(): bool
    {
        $this->disponible = false;
        return $this->save();
    }

    public function getLibelleCompletAttribute(): string
    {
        return "{$this->nom} - {$this->batiment} (Étage {$this->etage})";
    }

    public function getCapaciteAvecUniteAttribute(): string
    {
        return "{$this->capacite} places";
    }

    public function estOccupee($date, $heureDebut, $heureFin, $excludeEmploiTempsId = null): bool
    {
        $query = $this->emploisDuTemps()
            ->where('date_seance', $date)
            ->where(function ($q) use ($heureDebut, $heureFin) {
                $q->whereBetween('heure_debut', [$heureDebut, $heureFin])
                  ->orWhereBetween('heure_fin', [$heureDebut, $heureFin])
                  ->orWhere(function ($q) use ($heureDebut, $heureFin) {
                      $q->where('heure_debut', '<=', $heureDebut)
                        ->where('heure_fin', '>=', $heureFin);
                  });
            });

        if ($excludeEmploiTempsId) {
            $query->where('id', '!=', $excludeEmploiTempsId);
        }

        return $query->exists();
    }

    // Méthode statique pour obtenir les types de salles disponibles
    public static function getTypesSalle(): array
    {
        return [
            self::TYPE_AMPHI => 'Amphithéâtre',
            self::TYPE_TD => 'Salle de TD',
            self::TYPE_TP => 'Salle de TP',
            self::TYPE_REUNION => 'Salle de réunion',
            self::TYPE_AUTRE => 'Autre type de salle',
        ];
    }
}
