<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Etudiant extends Model
{
    protected $fillable = [
        'user_id',
        'cni',
        'date_naissance',
        'lieu_naissance',
        'adresse',
        'telephone',
        'nationalite',
        'sexe',
        'photo',
        'statut'
    ];

    protected $casts = [
        'date_naissance' => 'date',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class);
    }

    // Méthodes utilitaires
    public function getAgeAttribute(): int
    {
        return now()->diffInYears($this->date_naissance);
    }

    public function getNomCompletAttribute(): string
    {
        return $this->user ? $this->user->prenom . ' ' . $this->user->nom : '';
    }

    public function getDerniereInscriptionAttribute()
    {
        return $this->inscriptions()->latest()->first();
    }

    public function getMoyenneGeneraleAttribute(): ?float
    {
        $notes = $this->notes()
            ->selectRaw('AVG(note) as moyenne')
            ->first();

        return $notes ? round($notes->moyenne, 2) : null;
    }

    public function getTauxPresenceAttribute(): ?float
    {
        $total = $this->presences()->count();
        if ($total === 0) {
            return null;
        }

        $presents = $this->presences()->where('statut', 'présent')->count();
        
        return round(($presents / $total) * 100, 2);
    }
}
