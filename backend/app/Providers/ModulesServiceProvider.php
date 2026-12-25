<?php

namespace App\Providers;

use App\Contracts\Facturation\FacturationService as FacturationContract;
use App\Contracts\Housekeeping\HousekeepingService as HousekeepingContract;
use App\Contracts\Stock\StockService as StockContract;
use App\Services\Facturation\FacturationService;
use App\Services\Housekeeping\HousekeepingService;
use App\Services\Stock\StockService;
use Illuminate\Support\ServiceProvider;

/** Branche les interfaces inter-modules (docs/interfaces/README.md) sur les Services des modules. */
class ModulesServiceProvider extends ServiceProvider
{
    public array $singletons = [
        StockContract::class => StockService::class,               // I-01 M2 → M3
        HousekeepingContract::class => HousekeepingService::class, // I-02 M1 → M2
        FacturationContract::class => FacturationService::class,   // I-03 M1 → M4
    ];
}
