<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presence extends Model
{
    protected $fillable = [
        'etudiant_id',
        'matiere_id',
        'date_seance',
        'heure_debut',
        'heure_fin',
        'statut',
        'justificatif',
        'enseignant_id',
        'annee_universitaire'
    ];

    protected $casts = [
        'date_seance' => 'date',
        'heure_debut' => 'datetime',
        'heure_fin' => 'datetime',
    ];

    // Constantes pour les statuts de présence
    public const STATUT_PRESENT = 'présent';
    public const STATUT_ABSENT = 'absent';
    public const STATUT_RETARD = 'retard';
    public const STATUT_JUSTIFIE = 'justifié';

    // Relations
    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    // Scopes
    public function scopePourEtudiant($query, $etudiantId)
    {
        return $query->where('etudiant_id', $etudiantId);
    }

    public function scopePourMatiere($query, $matiereId)
    {
        return $query->where('matiere_id', $matiereId);
    }

    public function scopePourDate($query, $date)
    {
        return $query->whereDate('date_seance', $date);
    }

    public function scopePourAnneeUniversitaire($query, $annee)
    {
        return $query->where('annee_universitaire', $annee);
    }

    public function scopePourEnseignant($query, $enseignantId)
    {
        return $query->where('enseignant_id', $enseignantId);
    }

    public function scopePresences($query)
    {
        return $query->where('statut', self::STATUT_PRESENT);
    }

    public function scopeAbsences($query)
    {
        return $query->where('statut', self::STATUT_ABSENT);
    }

    public function scopeRetards($query)
    {
        return $query->where('statut', self::STATUT_RETARD);
    }

    public function scopeJustifiees($query)
    {
        return $query->where('statut', self::STATUT_JUSTIFIE);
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

    public function estJustifiee(): bool
    {
        return $this->statut === self::STATUT_JUSTIFIE || !empty($this->justificatif);
    }

    public function getStatutLibelleAttribute(): string
    {
        $libelles = [
            self::STATUT_PRESENT => 'Présent',
            self::STATUT_ABSENT => 'Absent',
            self::STATUT_RETARD => 'Retard',
            self::STATUT_JUSTIFIE => 'Absence justifiée',
        ];

        return $libelles[$this->statut] ?? 'Inconnu';
    }

    // Méthode statique pour obtenir les statuts disponibles
    public static function getStatuts(): array
    {
        return [
            self::STATUT_PRESENT => 'Présent',
            self::STATUT_ABSENT => 'Absent',
            self::STATUT_RETARD => 'Retard',
            self::STATUT_JUSTIFIE => 'Absence justifiée',
        ];
    }
}
