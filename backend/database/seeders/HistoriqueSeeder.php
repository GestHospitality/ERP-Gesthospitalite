<?php

namespace Database\Seeders;

use App\Exceptions\BusinessRuleException;
use App\Models\Facturation\Facture;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Client;
use App\Models\Housekeeping\AgentMenage;
use App\Models\Housekeeping\TacheMenage;
use App\Models\Stock\CommandeAchat;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Produit;
use App\Models\User;
use App\Services\Facturation\FacturationService;
use App\Services\Hebergement\HebergementService;
use App\Services\Housekeeping\HousekeepingService;
use App\Services\Stock\AchatService;
use App\Services\Stock\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Deux semaines d'activité simulée en passant par les vrais Services, dans l'ordre chronologique :
 * réservations, arrivées, factures, paiements, clôtures, ménages contrôlés avec sortie des produits, achats.
 * Aujourd'hui, la démo trouve des départs à traiter, des arrivées à accueillir et des chambres à tous les stades du ménage.
 */
class HistoriqueSeeder extends Seeder
{
    /** @var list<array{0: CarbonImmutable, 1: int, 2: string, 3: callable}> */
    private array $evenements = [];

    /** @var array<string, User> */
    private array $comptes = [];

    private CarbonImmutable $aujourdhui;

    private int $departsDuJour = 0;

    public function run(): void
    {
        mt_srand(2026);
        $this->aujourdhui = CarbonImmutable::today();
        $this->comptes = User::all()->keyBy('role')->all();

        $this->stockEtAchats();
        $this->sejours();
        $this->executer();
    }

    /** Ajoute une action à faire le jour $jour (relatif à aujourd'hui) à l'heure $heure, sous le rôle donné. */
    private function a(int $jour, string $heure, string $role, callable $action): void
    {
        $this->evenements[] = [$this->aujourdhui->addDays($jour)->setTimeFromTimeString($heure), count($this->evenements), $role, $action];
    }

    private function executer(): void
    {
        usort($this->evenements, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        foreach ($this->evenements as [$moment, , $role, $action]) {
            Carbon::setTestNow($moment);
            Auth::setUser($this->comptes[$role]);
            try {
                DB::transaction(fn () => $action());
            } catch (BusinessRuleException $e) {
                $this->command?->warn("{$moment->format('d/m H:i')} : {$e->getMessage()}");
            }
        }

        Carbon::setTestNow();
    }

    private function stockEtAchats(): void
    {
        $stock = app(StockService::class);
        $achats = app(AchatService::class);
        $p = Produit::pluck('id', 'code');
        $f = Fournisseur::pluck('id', 'nom');
        $lignes = fn (array $l) => collect($l)->map(fn ($q, $code) => ['produit_id' => $p[$code], 'quantite' => $q[0], 'prix_unitaire_ht' => $q[1]])->values()->all();

        $this->a(-16, '08:00', 'MAG', function () use ($stock, $p) {
            foreach (DemoSeeder::STOCK_INITIAL as $code => [$q, $prix]) {
                $stock->entrer($p[$code], (string) $q, (string) $prix, 'INVENTAIRE');
            }
        });

        $commandes = [
            [-9, -8, 'Atlas Amenities', ['ACC-SAVON' => [150, 1.75], 'ACC-SHAMP' => [150, 2.45], 'ACC-GEL' => [70, 2.6], 'ACC-PAPIER' => [60, 3.1]]],
            [-9, -7, 'Distribution Al Wafa', ['CON-EAU' => [144, 2.9], 'CON-CAFE' => [200, 3.4], 'CON-THE' => [100, 0.8]]],
            [-7, -6, 'Blanchisserie du Nord', ['LIN-LESSIVE' => [30, 21.5]]],
            [-4, -3, 'Hygiène Pro Maroc', ['ENT-NETT' => [8, 39], 'ENT-DESINF' => [8, 46], 'ENT-SACS' => [10, 18], 'ENT-VITRES' => [4, 32]]],
        ];
        foreach ($commandes as [$le, $recue, $fournisseur, $l]) {
            $bonRef = new \stdClass;
            $this->a($le, '09:30', 'MAG', function () use ($achats, $f, $fournisseur, $l, $lignes, $bonRef) {
                $bon = $achats->creer(['fournisseur_id' => $f[$fournisseur], 'date_livraison_prevue' => today()->addDay()], $lignes($l));
                $achats->envoyer($bon);
                $bonRef->id = $bon->id;
            });
            $this->a($recue, '10:15', 'MAG', function () use ($achats, $bonRef) {
                $achats->recevoir(CommandeAchat::findOrFail($bonRef->id));
            });
        }

        // Casse constatée par le magasinier
        $this->a(-5, '16:00', 'MAG', fn () => $stock->perte($p['ENT-DESINF'], '1', 'CASSE flacon tombé du chariot'));

        // Aujourd'hui : une commande envoyée en attente de livraison, un brouillon
        $this->a(0, '09:00', 'MAG', function () use ($achats, $f, $lignes) {
            $bon = $achats->creer(['fournisseur_id' => $f['Atlas Amenities'], 'date_livraison_prevue' => today()->addDay()],
                $lignes(['ACC-GEL' => [150, 2.6], 'ACC-PAPIER' => [150, 3.1], 'ACC-MOUCH' => [30, 6]]));
            $achats->envoyer($bon);
            $achats->creer(['fournisseur_id' => $f['Blanchisserie du Nord']], $lignes(['LIN-LESSIVE' => [25, 21.5]]));
        });
    }

    private function sejours(): void
    {
        $clients = Client::pluck('id')->all();
        $agents = AgentMenage::where('actif', true)->pluck('id')->all();

        foreach (Chambre::with('type')->where('etat', '!=', 'HORS_SERVICE')->orderBy('numero')->get() as $chambre) {
            $t = -16 + mt_rand(0, 3);
            while ($t <= 12) {
                $suite = $chambre->type->categorie === 'SUITE';
                $duree = $suite ? mt_rand(2, 5) : mt_rand(1, 4);
                $this->sejour($chambre, $t, $t + $duree, $clients[array_rand($clients)], $agents);
                $t += $duree + (mt_rand(0, 9) < 6 ? 0 : mt_rand(1, 3));
            }
        }
    }

    private function sejour(Chambre $chambre, int $arrivee, int $depart, int $clientId, array $agents): void
    {
        $capacite = $chambre->type->capacite;
        $adultes = min($capacite, mt_rand(1, 10) <= 3 ? 1 : 2);
        $enfants = $capacite > 2 ? mt_rand(0, $capacite - $adultes) : 0;
        $donnees = [
            'client_id' => $clientId, 'chambre_id' => $chambre->id, 'adultes' => $adultes, 'enfants' => $enfants,
            'date_arrivee' => $this->aujourdhui->addDays($arrivee)->toDateString(),
            'date_depart' => $this->aujourdhui->addDays($depart)->toDateString(),
            'petit_dejeuner' => mt_rand(1, 100) <= 65, 'dejeuner' => mt_rand(1, 100) <= 20,
        ];
        $annulee = mt_rand(1, 100) <= 6;
        $s = new \stdClass;
        $s->resa = null;
        $heb = app(HebergementService::class);

        $this->a($arrivee - mt_rand(2, 20), sprintf('%02d:%02d', mt_rand(9, 18), mt_rand(0, 59)), 'REC', function () use ($heb, $donnees, $s) {
            $s->resa = $heb->reserver($donnees);
        });

        if ($annulee) {
            $this->a($arrivee - 1, '11:00', 'REC', fn () => $s->resa && $heb->annuler($s->resa));

            return;
        }

        if ($arrivee < 0) {
            $this->a($arrivee, sprintf('%02d:%02d', mt_rand(14, 20), mt_rand(0, 59)), 'REC', fn () => $s->resa && $heb->arrivee($s->resa->fresh()));
        }

        if ($depart > 0 || $arrivee >= 0) {
            return;
        }

        // Départ : ce qui est déjà fait dépend du jour (aujourd'hui, des étapes restent à faire pendant la démo)
        $etape = $depart < 0 ? 9 : [0, 5, 6, 1, 3, 7, 2, 4][$this->departsDuJour++ % 8];
        $jour = $depart;
        $h = fn (int $min) => sprintf('%02d:%02d', 8 + intdiv($min, 60), $min % 60);
        $base = $depart < 0 ? mt_rand(120, 200) : mt_rand(0, 60);
        $mode = ['ESPECES', 'CARTE', 'CARTE', 'CARTE', 'VIREMENT'][mt_rand(0, 4)];
        $agent = $agents[array_rand($agents)];
        $refus = mt_rand(1, 100) <= 12;
        $tache = fn () => TacheMenage::where('reservation_id', $s->resa->id)->firstOrFail();

        if ($etape >= 1) {
            $this->a($jour, $h($base), 'REC', fn () => $heb->facturer($s->resa->fresh()));
        }
        if ($etape >= 2) {
            $this->a($jour, $h($base + 8), 'CAI', fn () => app(FacturationService::class)->payer(Facture::where('reservation_id', $s->resa->id)->firstOrFail(), $mode));
        }
        if ($etape >= 3) {
            $this->a($jour, $h($base + 15), 'REC', fn () => $heb->cloturer($s->resa->fresh()));
        }
        if ($etape >= 5) {
            $this->a($jour, $h($base + 40), 'HSK', fn () => app(HousekeepingService::class)->attribuer($tache(), $agent));
        }
        if ($etape >= 6) {
            $this->a($jour, $h($base + 95), 'HSK', fn () => app(HousekeepingService::class)->terminer($tache()));
        }
        if ($etape >= 7) {
            $hk = app(HousekeepingService::class);
            $controler = function () use ($hk, $tache) {
                $t = $tache();

                return $hk->controler($t, true, $hk->kit($t->chambre)->pluck('quantite', 'produit_id')->all());
            };
            if ($refus) {
                $this->a($jour, $h($base + 105), 'HSK', fn () => $hk->controler($tache(), false, [], 'Salle de bain à reprendre : traces sur le miroir.'));
                $this->a($jour, $h($base + 130), 'HSK', fn () => $hk->terminer($tache()));
                $this->a($jour, $h($base + 140), 'HSK', $controler);
            } else {
                $this->a($jour, $h($base + 110), 'HSK', $controler);
            }
        }
    }
}
