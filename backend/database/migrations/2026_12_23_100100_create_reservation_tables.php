<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M1 Clients et réservations : clients, chambres (et leur état), réservations avec option petit-déjeuner / déjeuner.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('prenom', 100)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('piece_identite', 30)->nullable();
            $table->string('nationalite', 60)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('chambres', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 10)->unique();
            $table->unsignedTinyInteger('etage');
            $table->foreignId('type_id')->constrained('types_chambre')->restrictOnDelete();
            // DISPONIBLE | OCCUPEE | A_NETTOYER | EN_NETTOYAGE | A_CONTROLER | HORS_SERVICE
            $table->string('etat', 12)->default('DISPONIBLE')->index();
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('chambre_id')->constrained('chambres')->restrictOnDelete();
            $table->date('date_arrivee');
            $table->date('date_depart');
            $table->unsignedTinyInteger('adultes')->default(1);
            $table->unsignedTinyInteger('enfants')->default(0);
            $table->decimal('prix_nuit_ttc', 14, 2);
            // Options choisies à la réservation, tarif figé au moment de la réservation
            $table->boolean('petit_dejeuner')->default(false);
            $table->boolean('dejeuner')->default(false);
            $table->decimal('prix_petit_dejeuner', 14, 2)->default(0);
            $table->decimal('prix_dejeuner', 14, 2)->default(0);
            $table->string('statut', 12)->default('CONFIRMEE')->index(); // CONFIRMEE | EN_COURS | TERMINEE | ANNULEE
            $table->timestamp('arrivee_le')->nullable();
            $table->timestamp('depart_le')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
            $table->index(['chambre_id', 'date_arrivee', 'date_depart']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('chambres');
        Schema::dropIfExists('clients');
    }
};
