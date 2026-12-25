<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M2 Housekeeping : agents de ménage (sans compte de connexion) et tâches de ménage.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents_menage', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('telephone', 30)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('taches_menage', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->foreignId('chambre_id')->constrained('chambres')->restrictOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents_menage')->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
            $table->date('date');
            $table->string('statut', 12)->default('A_ATTRIBUER')->index(); // A_ATTRIBUER | ATTRIBUEE | A_CONTROLER | CONTROLEE
            $table->string('motif', 100)->nullable(); // Départ du client, remise en service…
            $table->timestamp('attribuee_le')->nullable();
            $table->timestamp('terminee_le')->nullable();
            $table->timestamp('controlee_le')->nullable();
            $table->foreignId('controleur_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->unsignedTinyInteger('nb_refus')->default(0);
            $table->string('remarque', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->foreign('tache_menage_id')->references('id')->on('taches_menage')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->dropForeign(['tache_menage_id']);
        });
        Schema::dropIfExists('taches_menage');
        Schema::dropIfExists('agents_menage');
    }
};
