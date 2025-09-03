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
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained()->onDelete('cascade');
            $table->string('annee_universitaire');
            $table->string('niveau');
            $table->string('filiere');
            $table->string('numero_inscription')->unique();
            $table->date('date_inscription');
            $table->enum('type_inscription', ['nouveau', 'réinscription']);
            $table->decimal('frais_inscription', 10, 2);
            $table->enum('statut', ['en attente', 'validée', 'rejetée'])->default('en attente');
            $table->text('remarques')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
