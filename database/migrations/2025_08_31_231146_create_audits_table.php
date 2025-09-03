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
        Schema::create('audits', function (Blueprint $table) {
            $table->id();
            $table->string('event');  // created, updated, deleted, etc.
            $table->string('auditable_type');  // Le modèle concerné
            $table->unsignedBigInteger('auditable_id');  // L'ID du modèle concerné
            $table->json('old_values')->nullable();  // Anciennes valeurs avant modification
            $table->json('new_values')->nullable();  // Nouvelles valeurs après modification
            $table->string('url')->nullable();  // URL de la requête
            $table->string('ip_address', 45)->nullable();  // Adresse IP de l'utilisateur
            $table->text('user_agent')->nullable();  // User agent du navigateur
            
            // Clé étrangère pour l'utilisateur qui a effectué l'action
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');
                
            $table->timestamps();
            
            // Index pour les recherches fréquentes
            $table->index(['auditable_type', 'auditable_id']);
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};
