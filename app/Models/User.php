<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Enseignant;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'role',
        'telephone',
        'adresse',
        'photo',
        'actif'
    ];

    protected $attributes = [
        'actif' => true
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'actif' => 'boolean'
    ];

    // Relations
    public function etudiant()
    {
        return $this->hasOne(Etudiant::class);
    }
    
    public function enseignant()
    {
        return $this->hasOne(Enseignant::class);
    }

    public function matieresEnseignees()
    {
        return $this->hasMany(Matiere::class, 'enseignant_id');
    }

    public function notes()
    {
        return $this->hasMany(Note::class, 'enseignant_id');
    }

    public function presences()
    {
        return $this->hasMany(Presence::class, 'enseignant_id');
    }

    public function emploisDuTemps()
    {
        return $this->hasMany(EmploiTemps::class, 'enseignant_id');
    }

    // Méthodes de vérification de rôle avec Spatie
    public function isAdmin()
    {
        return $this->hasRole('admin');
    }

    public function isEditeur()
    {
        return $this->hasRole('editeur');
    }

    public function isEtudiant()
    {
        return $this->hasRole('etudiant');
    }
    
    public function isEnseignant()
    {
        return $this->hasRole('enseignant');
    }

    // Accessor pour le nom complet
    public function getFullNameAttribute()
    {
        return "{$this->prenom} {$this->nom}";
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
