<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M0 Référentiel : paramètres de l'hôtel, types de chambres et de suites avec leur tarif, catégories de produits.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 40)->primary();
            $table->string('libelle', 120);
            $table->string('valeur', 255);
            $table->string('type', 10)->default('TEXTE'); // TEXTE | MONTANT | POURCENT
            $table->timestamps();
        });

        Schema::create('types_chambre', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('libelle', 100);
            $table->string('categorie', 8)->default('CHAMBRE'); // CHAMBRE | SUITE
            $table->unsignedTinyInteger('capacite');
            $table->decimal('prix_nuit_ttc', 14, 2);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('categories_produits', function (Blueprint $table) {
            $table->id();
            $table->string('libelle', 100)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories_produits');
        Schema::dropIfExists('types_chambre');
        Schema::dropIfExists('parametres');
    }
};
