<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M4 Facturation et paiements : une facture par séjour, ses lignes, l'historique des règlements.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->foreignId('reservation_id')->unique()->constrained('reservations')->restrictOnDelete();
            $table->string('client', 150);
            $table->decimal('total_ht', 14, 2);
            $table->decimal('total_tva', 14, 2);
            $table->decimal('total_ttc', 14, 2);
            $table->string('statut', 12)->default('A_PAYER')->index(); // A_PAYER | PAYEE
            $table->foreignId('user_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lignes_facture', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained('factures')->cascadeOnDelete();
            $table->string('libelle', 150);
            $table->decimal('quantite', 14, 4);
            $table->decimal('prix_unitaire_ttc', 14, 2);
            $table->decimal('tva_taux', 5, 2);
            $table->decimal('montant_ht', 14, 2);
            $table->decimal('montant_ttc', 14, 2);
            $table->timestamps();
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained('factures')->restrictOnDelete();
            $table->string('mode', 10); // ESPECES | CARTE | VIREMENT | CHEQUE
            $table->decimal('montant', 14, 2);
            $table->string('reference', 60)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('lignes_facture');
        Schema::dropIfExists('factures');
    }
};
