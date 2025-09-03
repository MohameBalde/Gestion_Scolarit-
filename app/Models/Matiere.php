<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Matiere extends Model
{
    protected $fillable = [
        'code',
        'nom',
        'coefficient',
        'volume_horaire',
        'description',
        'niveau',
        'filiere',
        'enseignant_id'
    ];

    protected $casts = [
        'coefficient' => 'integer',
        'volume_horaire' => 'integer',
    ];

    // Relations
    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enseignant_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class);
    }

    public function emploisDuTemps(): HasMany
    {
        return $this->hasMany(EmploiTemps::class);
    }

    // Scopes
    public function scopePourNiveau($query, $niveau)
    {
        return $query->where('niveau', $niveau);
    }

    public function scopePourFiliere($query, $filiere)
    {
        return $query->where('filiere', $filiere);
    }

    public function scopePourEnseignant($query, $enseignantId)
    {
        return $query->where('enseignant_id', $enseignantId);
    }

    // Méthodes utilitaires
    public function getLibelleCompletAttribute(): string
    {
        return "{$this->code} - {$this->nom} (Coef. {$this->coefficient})";
    }

    public function getNbHeuresRestantesAttribute(): int
    {
        $heuresEffectuees = $this->presences()
            ->selectRaw('SUM(TIMESTAMPDIFF(HOUR, heure_debut, heure_fin)) as total')
            ->value('total') ?? 0;

        return max(0, $this->volume_horaire - $heuresEffectuees);
    }

    public function getMoyenneGeneraleAttribute(): ?float
    {
        $moyenne = $this->notes()
            ->selectRaw('AVG(note) as moyenne')
            ->value('moyenne');

        return $moyenne ? round($moyenne, 2) : null;
    }

    public function getTauxReussiteAttribute(): ?float
    {
        $totalNotes = $this->notes()->count();
        if ($totalNotes === 0) {
            return null;
        }

        $notesValidees = $this->notes()
            ->where('note', '>=', 10)
            ->count();

        return round(($notesValidees / $totalNotes) * 100, 2);
    }
}
