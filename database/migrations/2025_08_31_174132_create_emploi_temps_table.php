<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('emploi_temps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matiere_id')->constrained()->onDelete('cascade');
            $table->foreignId('salle_id')->constrained()->onDelete('cascade');
            $table->foreignId('enseignant_id')->constrained('users')->onDelete('cascade');
            $table->enum('jour', ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi']);
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->string('groupe')->nullable(); // Pour les TD/TP
            $table->string('niveau');
            $table->string('filiere');
            $table->string('annee_universitaire');
            $table->boolean('actif')->default(true);
            $table->text('commentaire')->nullable();
            $table->timestamps();
            
            // Contrainte pour éviter les chevauchements de salles
            $table->unique(['salle_id', 'jour', 'heure_debut', 'annee_universitaire'], 'salle_disponibilite');
            // Contrainte pour éviter les chevauchements d'enseignants
            $table->unique(['enseignant_id', 'jour', 'heure_debut', 'annee_universitaire'], 'enseignant_disponibilite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emploi_temps');
    }
};
