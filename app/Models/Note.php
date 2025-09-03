<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    protected $fillable = [
        'etudiant_id',
        'matiere_id',
        'note',
        'type_note',
        'session',
        'annee_universitaire',
        'commentaire',
        'enseignant_id',
        'date_evaluation'
    ];

    protected $casts = [
        'note' => 'decimal:2',
        'date_evaluation' => 'date',
    ];

    // Constantes pour les types de notes
    public const TYPE_CC = 'CC';
    public const TYPE_DS = 'DS';
    public const TYPE_EXAMEN = 'Examen';
    public const TYPE_TP = 'TP';
    public const TYPE_PROJET = 'Projet';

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

    public function scopePourSession($query, $session)
    {
        return $query->where('session', $session);
    }

    public function scopePourAnneeUniversitaire($query, $annee)
    {
        return $query->where('annee_universitaire', $annee);
    }

    public function scopePourEnseignant($query, $enseignantId)
    {
        return $query->where('enseignant_id', $enseignantId);
    }

    // Méthodes utilitaires
    public function estValidee(): bool
    {
        return $this->note >= 10.0;
    }

    public function getAppreciationAttribute(): string
    {
        if ($this->note >= 16) {
            return 'Très bien';
        } elseif ($this->note >= 14) {
            return 'Bien';
        } elseif ($this->note >= 12) {
            return 'Assez bien';
        } elseif ($this->note >= 10) {
            return 'Passable';
        } else {
            return 'Insuffisant';
        }
    }

    public function getNoteSurVingtAttribute(): string
    {
        return number_format($this->note, 2, ',', ' ') . ' / 20';
    }

    // Méthode statique pour obtenir les types de notes disponibles
    public static function getTypesNote(): array
    {
        return [
            self::TYPE_CC => 'Contrôle Continu',
            self::TYPE_DS => 'Devoir Surveillé',
            self::TYPE_EXAMEN => 'Examen',
            self::TYPE_TP => 'Travaux Pratiques',
            self::TYPE_PROJET => 'Projet',
        ];
    }
}
