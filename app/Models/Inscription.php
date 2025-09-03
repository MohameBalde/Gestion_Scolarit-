<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscription extends Model
{
    protected $fillable = [
        'etudiant_id',
        'annee_universitaire',
        'niveau',
        'filiere',
        'numero_inscription',
        'date_inscription',
        'type_inscription',
        'frais_inscription',
        'statut',
        'remarques'
    ];

    protected $casts = [
        'date_inscription' => 'date',
        'frais_inscription' => 'decimal:2',
    ];

    // Relations
    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class);
    }

    // Scopes
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en attente');
    }

    public function scopeValidees($query)
    {
        return $query->where('statut', 'validée');
    }

    public function scopeRejetees($query)
    {
        return $query->where('statut', 'rejetée');
    }

    public function scopePourAnneeUniversitaire($query, $annee)
    {
        return $query->where('annee_universitaire', $annee);
    }

    public function scopePourNiveau($query, $niveau)
    {
        return $query->where('niveau', $niveau);
    }

    public function scopePourFiliere($query, $filiere)
    {
        return $query->where('filiere', $filiere);
    }

    // Méthodes utilitaires
    public function valider()
    {
        $this->statut = 'validée';
        return $this->save();
    }

    public function rejeter()
    {
        $this->statut = 'rejetée';
        return $this->save();
    }

    public function estValidee(): bool
    {
        return $this->statut === 'validée';
    }

    public function estEnAttente(): bool
    {
        return $this->statut === 'en attente';
    }

    public function estRejetee(): bool
    {
        return $this->statut === 'rejetée';
    }

    // Accessor pour le libellé complet
    public function getLibelleCompletAttribute(): string
    {
        return "Inscription {$this->type_inscription} - {$this->annee_universitaire}";
    }
}
