<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M3 Stocks et approvisionnement : produits (quantité et CUMP), mouvements, fournisseurs, commandes d'achat.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 150);
            $table->foreignId('categorie_id')->nullable()->constrained('categories_produits')->nullOnDelete();
            $table->string('unite', 15); // unité, flacon, rouleau, litre…
            $table->decimal('quantite', 14, 4)->default(0);
            $table->decimal('cump', 14, 4)->default(0);
            $table->decimal('seuil_alerte', 14, 4)->default(0);
            $table->decimal('quantite_par_menage', 14, 4)->default(0); // dose utilisée pour préparer une chambre (M2)
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->string('contact', 100)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('ice', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('commandes_achat', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->nullable()->unique();
            $table->foreignId('fournisseur_id')->constrained('fournisseurs')->restrictOnDelete();
            $table->string('statut', 12)->default('BROUILLON')->index(); // BROUILLON | ENVOYEE | RECUE | ANNULEE
            $table->date('date_commande');
            $table->date('date_livraison_prevue')->nullable();
            $table->timestamp('recue_le')->nullable();
            $table->decimal('total_ht', 14, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lignes_commande_achat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commandes_achat')->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->decimal('quantite', 14, 4);
            $table->decimal('prix_unitaire_ht', 14, 4);
            $table->decimal('quantite_recue', 14, 4)->nullable();
            $table->timestamps();
        });

        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->restrictOnDelete();
            $table->string('type', 15)->index(); // ENTREE | SORTIE_MENAGE | PERTE
            $table->decimal('quantite', 14, 4); // toujours positive
            $table->decimal('cout_unitaire', 14, 4);
            $table->decimal('cump_apres', 14, 4);
            $table->decimal('stock_apres', 14, 4);
            $table->string('origine', 30)->nullable(); // ACH-000001, TM-000012, INVENTAIRE…
            $table->string('motif', 255)->nullable();
            $table->unsignedBigInteger('tache_menage_id')->nullable()->index(); // clé étrangère ajoutée avec M2
            $table->foreignId('user_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock');
        Schema::dropIfExists('lignes_commande_achat');
        Schema::dropIfExists('commandes_achat');
        Schema::dropIfExists('fournisseurs');
        Schema::dropIfExists('produits');
    }
};
