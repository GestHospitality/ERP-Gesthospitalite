<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Base de démonstration : référentiel de l'hôtel + deux semaines d'activité simulée. */
    public function run(): void
    {
        $this->call([DemoSeeder::class, HistoriqueSeeder::class]);
    }
}
