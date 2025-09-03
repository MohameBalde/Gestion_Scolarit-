<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained()->onDelete('cascade');
            $table->foreignId('matiere_id')->constrained()->onDelete('cascade');
            $table->decimal('note', 5, 2); // Note sur 20 avec 2 décimales
            $table->enum('type_note', ['CC', 'DS', 'Examen', 'TP', 'Projet']);
            $table->string('session');
            $table->string('annee_universitaire');
            $table->text('commentaire')->nullable();
            $table->foreignId('enseignant_id')->constrained('users')->onDelete('cascade');
            $table->date('date_evaluation');
            $table->timestamps();
            
            // Contrainte d'unicité simplifiée
            $table->string('unique_key', 100);
            
            // Uniquement sur les champs essentiels pour éviter de dépasser la limite
            $table->unique(
                ['etudiant_id', 'matiere_id', 'type_note', 'session'],
                'note_unique_key'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
