<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class EmploiTemps extends Model
{
    protected $table = 'emploi_temps';
    
    protected $fillable = [
        'matiere_id',
        'salle_id',
        'enseignant_id',
        'jour',
        'heure_debut',
        'heure_fin',
        'groupe',
        'niveau',
        'filiere',
        'annee_universitaire',
        'actif',
        'commentaire'
    ];

    protected $casts = [
        'heure_debut' => 'datetime',
        'heure_fin' => 'datetime',
        'actif' => 'boolean',
    ];

    // Constantes pour les jours de la semaine
    public const LUNDI = 'lundi';
    public const MARDI = 'mardi';
    public const MERCREDI = 'mercredi';
    public const JEUDI = 'jeudi';
    public const VENDREDI = 'vendredi';
    public const SAMEDI = 'samedi';

    // Relations
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    // Scopes
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopePourJour($query, $jour)
    {
        return $query->where('jour', $jour);
    }

    public function scopePourEnseignant($query, $enseignantId)
    {
        return $query->where('enseignant_id', $enseignantId);
    }

    public function scopePourMatiere($query, $matiereId)
    {
        return $query->where('matiere_id', $matiereId);
    }

    public function scopePourSalle($query, $salleId)
    {
        return $query->where('salle_id', $salleId);
    }

    public function scopePourNiveau($query, $niveau)
    {
        return $query->where('niveau', $niveau);
    }

    public function scopePourFiliere($query, $filiere)
    {
        return $query->where('filiere', $filiere);
    }

    public function scopePourGroupe($query, $groupe)
    {
        return $query->where('groupe', $groupe);
    }

    public function scopePourAnneeUniversitaire($query, $annee)
    {
        return $query->where('annee_universitaire', $annee);
    }

    // Méthodes utilitaires
    public function getDureeSeanceAttribute(): int
    {
        return $this->heure_debut->diffInMinutes($this->heure_fin);
    }

    public function getDureeSeanceHeuresAttribute(): float
    {
        return round($this->getDureeSeanceAttribute() / 60, 2);
    }

    public function getJourLibelleAttribute(): string
    {
        $jours = [
            self::LUNDI => 'Lundi',
            self::MARDI => 'Mardi',
            self::MERCREDI => 'Mercredi',
            self::JEUDI => 'Jeudi',
            self::VENDREDI => 'Vendredi',
            self::SAMEDI => 'Samedi',
        ];

        return $jours[$this->jour] ?? $this->jour;
    }

    public function getPlageHoraireAttribute(): string
    {
        return $this->heure_debut->format('H:i') . ' - ' . $this->heure_fin->format('H:i');
    }

    public function estEnConflit(): bool
    {
        // Vérifie si cet emploi du temps est en conflit avec d'autres
        return self::where('id', '!=', $this->id)
            ->where('jour', $this->jour)
            ->where('salle_id', $this->salle_id)
            ->where(function ($query) {
                $query->whereBetween('heure_debut', [$this->heure_debut, $this->heure_fin])
                    ->orWhereBetween('heure_fin', [$this->heure_debut, $this->heure_fin])
                    ->orWhere(function ($q) {
                        $q->where('heure_debut', '<=', $this->heure_debut)
                            ->where('heure_fin', '>=', $this->heure_fin);
                    });
            })
            ->exists();
    }

    // Méthode statique pour obtenir les jours de la semaine
    public static function getJoursSemaine(): array
    {
        return [
            self::LUNDI => 'Lundi',
            self::MARDI => 'Mardi',
            self::MERCREDI => 'Mercredi',
            self::JEUDI => 'Jeudi',
            self::VENDREDI => 'Vendredi',
            self::SAMEDI => 'Samedi',
        ];
    }
}
