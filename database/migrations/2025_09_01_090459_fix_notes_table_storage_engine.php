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
        // Changer le moteur de stockage en InnoDB
        \DB::statement('ALTER TABLE notes ENGINE = InnoDB');
        
        // Modifier les colonnes pour réduire leur taille
        \DB::statement('ALTER TABLE notes 
            MODIFY session VARCHAR(50) NOT NULL,
            MODIFY annee_universitaire VARCHAR(20) NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rétablir les valeurs par défaut si nécessaire
        \DB::statement('ALTER TABLE notes 
            MODIFY session VARCHAR(255) NOT NULL,
            MODIFY annee_universitaire VARCHAR(255) NOT NULL');
    }
};
