<?php

namespace App\Contracts\Facturation;

use App\Models\Facturation\Facture;
use App\Models\Hebergement\Reservation;

/**
 * I-03 (M1 → M4) – Facture du séjour au départ : nuitées et option petit-déjeuner / déjeuner.
 */
interface FacturationService
{
    public function facturerSejour(Reservation $reservation): Facture;
}
