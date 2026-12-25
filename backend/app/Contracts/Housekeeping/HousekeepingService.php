<?php

namespace App\Contracts\Housekeeping;

use App\Models\Housekeeping\TacheMenage;

/**
 * I-02 (M1 → M2) – Au départ du client, la chambre passe « À nettoyer » et une tâche de ménage est créée.
 */
interface HousekeepingService
{
    public function chambreLiberee(int $chambreId, ?int $reservationId, string $motif = 'Départ du client'): TacheMenage;
}
