<?php

namespace Tests\Feature;

use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Client;
use App\Models\Housekeeping\AgentMenage;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Produit;
use App\Models\User;
use App\Services\Stock\StockService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Scénario principal de la démarche, par l'API et avec les rôles de chaque étape :
 * réservation avec option → arrivée → facture → paiement → clôture → ménage → contrôle → chambre disponible.
 */
class ScenarioHotelTest extends TestCase
{
    use RefreshDatabase;

    private Chambre $chambre;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        Carbon::setTestNow(today()->setTime(10, 0));
        $this->chambre = Chambre::where('numero', '101')->first(); // Chambre standard, 650 MAD la nuit
        DB::transaction(function () {
            Sanctum::actingAs(User::where('role', 'MAG')->first());
            foreach (DemoSeeder::STOCK_INITIAL as $code => [$q, $prix]) {
                app(StockService::class)->entrer(Produit::where('code', $code)->value('id'), (string) $q, (string) $prix, 'INVENTAIRE');
            }
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function en(string $role): void
    {
        Sanctum::actingAs(User::where('role', $role)->first());
    }

    private function reserver(int $du = 0, int $au = 2, array $options = []): int
    {
        $this->en('REC');

        return $this->postJson('/api/reservations', [
            'client_id' => Client::first()->id, 'chambre_id' => $this->chambre->id, 'adultes' => 2,
            'date_arrivee' => today()->addDays($du)->toDateString(), 'date_depart' => today()->addDays($au)->toDateString(),
        ] + $options)->assertCreated()->json('id');
    }

    public function test_scenario_complet_de_la_reservation_a_la_remise_en_disponibilite(): void
    {
        $resa = $this->reserver(0, 2, ['petit_dejeuner' => true]);
        $this->postJson("/api/reservations/$resa/arrivee")->assertOk()->assertJsonPath('statut', 'EN_COURS');
        $this->assertSame('OCCUPEE', $this->chambre->fresh()->etat);

        // Départ deux jours plus tard : 2 nuits × 650 + petit-déjeuner 2 pers. × 2 jours × 80 = 1 620 MAD TTC
        Carbon::setTestNow(today()->addDays(2)->setTime(10, 30));
        $facture = $this->postJson("/api/reservations/$resa/facturer")->assertCreated()
            ->assertJsonPath('total_ttc', '1620.00')->assertJsonPath('total_ht', '1472.73')->assertJsonCount(2, 'lignes')->json('id');

        // RG-M1-06 : pas de clôture tant que la facture n'est pas réglée
        $this->postJson("/api/reservations/$resa/cloturer")->assertStatus(422)->assertJsonPath('code', 'RG-M1-06');

        $this->en('CAI');
        $this->postJson("/api/factures/$facture/payer", ['mode' => 'CARTE', 'montant' => 1000])->assertOk()->assertJsonPath('statut', 'A_PAYER');
        $this->postJson("/api/factures/$facture/payer", ['mode' => 'ESPECES', 'montant' => 700])->assertStatus(422)->assertJsonPath('code', 'RG-M4-03');
        $this->postJson("/api/factures/$facture/payer", ['mode' => 'ESPECES'])->assertOk()->assertJsonPath('statut', 'PAYEE');

        $this->en('REC');
        $this->postJson("/api/reservations/$resa/cloturer")->assertOk()->assertJsonPath('statut', 'TERMINEE');
        $this->assertSame('A_NETTOYER', $this->chambre->fresh()->etat);

        // Housekeeping : attribution, ménage, contrôle avec sortie des produits
        $this->en('HSK');
        $tache = $this->getJson('/api/housekeeping/tableau')->assertOk()->json('taches.0.id');
        $agent = AgentMenage::where('actif', true)->first()->id;
        $this->postJson("/api/taches-menage/$tache/attribuer", ['agent_id' => $agent])->assertOk()->assertJsonPath('statut', 'ATTRIBUEE');
        $this->postJson("/api/taches-menage/$tache/terminer")->assertOk()->assertJsonPath('statut', 'A_CONTROLER');
        $this->assertSame('A_CONTROLER', $this->chambre->fresh()->etat);

        $savon = Produit::where('code', 'ACC-SAVON')->first();
        $this->postJson("/api/taches-menage/$tache/controler", ['conforme' => true, 'produits' => [$savon->id => 2]])
            ->assertOk()->assertJsonPath('statut', 'CONTROLEE');

        $this->assertSame('DISPONIBLE', $this->chambre->fresh()->etat);
        $this->assertSame('178.0000', (string) $savon->fresh()->quantite);
        $this->assertDatabaseHas('mouvements_stock', ['produit_id' => $savon->id, 'type' => 'SORTIE_MENAGE', 'tache_menage_id' => $tache]);
    }

    public function test_RG_M1_02_pas_de_double_reservation(): void
    {
        $this->reserver(1, 4);
        $this->postJson('/api/reservations', [
            'client_id' => Client::first()->id, 'chambre_id' => $this->chambre->id,
            'date_arrivee' => today()->addDays(3)->toDateString(), 'date_depart' => today()->addDays(5)->toDateString(),
        ])->assertStatus(422)->assertJsonPath('code', 'RG-M1-02');

        // Le jour du départ, la chambre peut être reprise
        $this->reserver(4, 6);
    }

    public function test_RG_M1_04_arrivee_refusee_si_la_chambre_n_est_pas_disponible(): void
    {
        $this->chambre->update(['etat' => 'A_NETTOYER']);
        $resa = $this->reserver(0, 1);

        $this->postJson("/api/reservations/$resa/arrivee")->assertStatus(422)->assertJsonPath('code', 'RG-M1-04');
    }

    public function test_depart_anticipe_et_option_dejeuner(): void
    {
        $resa = $this->reserver(0, 4, ['dejeuner' => true]);
        $this->postJson("/api/reservations/$resa/arrivee")->assertOk();

        // Le client part après une nuit au lieu de quatre : 650 + 2 × 150
        Carbon::setTestNow(today()->addDay()->setTime(9, 0));
        $this->postJson("/api/reservations/$resa/facturer")->assertCreated()->assertJsonPath('total_ttc', '950.00');
        $this->postJson("/api/reservations/$resa/facturer")->assertStatus(422)->assertJsonPath('code', 'RG-M4-02');
    }

    public function test_controle_non_conforme_et_stock_insuffisant(): void
    {
        $this->en('HSK');
        $tache = $this->postJson('/api/taches-menage', ['chambre_id' => $this->chambre->id, 'motif' => 'Remise en état'])->assertCreated()->json('id');
        $this->postJson('/api/taches-menage', ['chambre_id' => $this->chambre->id, 'motif' => 'Doublon'])->assertStatus(422)->assertJsonPath('code', 'RG-M2-01');

        $inactif = AgentMenage::where('actif', false)->first()->id;
        $this->postJson("/api/taches-menage/$tache/attribuer", ['agent_id' => $inactif])->assertStatus(422)->assertJsonPath('code', 'RG-M2-03');

        $this->postJson("/api/taches-menage/$tache/attribuer", ['agent_id' => AgentMenage::where('actif', true)->first()->id])->assertOk();
        $this->postJson("/api/taches-menage/$tache/terminer")->assertOk();

        // Non conforme : retour à l'agent, motif obligatoire
        $this->postJson("/api/taches-menage/$tache/controler", ['conforme' => false])->assertStatus(422);
        $this->postJson("/api/taches-menage/$tache/controler", ['conforme' => false, 'remarque' => 'Poussière sous le lit'])
            ->assertOk()->assertJsonPath('statut', 'ATTRIBUEE')->assertJsonPath('nb_refus', 1);
        $this->postJson("/api/taches-menage/$tache/terminer")->assertOk();

        // RG-M3-02 : le contrôle est refusé et rien ne sort du stock si un produit manque
        $savon = Produit::where('code', 'ACC-SAVON')->first();
        $mouchoirs = Produit::where('code', 'ACC-MOUCH')->first();
        $this->postJson("/api/taches-menage/$tache/controler", ['conforme' => true, 'produits' => [$savon->id => 2, $mouchoirs->id => 999]])
            ->assertStatus(422)->assertJsonPath('code', 'RG-M3-02');
        $this->assertSame('180.0000', (string) $savon->fresh()->quantite);
        $this->assertSame('A_CONTROLER', $this->chambre->fresh()->etat);
    }

    public function test_droits_par_role(): void
    {
        $tacheUrl = '/api/taches-menage';
        $this->en('REC');
        $this->postJson($tacheUrl, ['chambre_id' => $this->chambre->id, 'motif' => 'x'])->assertForbidden();
        $this->getJson('/api/tableau-de-bord')->assertForbidden();

        $this->en('CAI');
        $this->postJson('/api/reservations', [])->assertForbidden();

        $this->en('MAG');
        $this->getJson('/api/factures')->assertForbidden();

        $this->en('DIR');
        $this->getJson('/api/tableau-de-bord')->assertOk()->assertJsonStructure(['occupation', 'ca_ttc', 'menages', 'alertes_stock']);
        $this->postJson('/api/stocks/pertes', [])->assertForbidden();
    }

    public function test_reception_d_une_commande_fournisseur_et_cump(): void
    {
        $this->en('MAG');
        $gel = Produit::where('code', 'ACC-GEL')->first(); // 140 à 2,50
        $bon = $this->postJson('/api/achats', ['fournisseur_id' => Fournisseur::first()->id, 'lignes' => [['produit_id' => $gel->id, 'quantite' => 60, 'prix_unitaire_ht' => 3]]])
            ->assertCreated()->assertJsonPath('total_ht', '180.00')->json('id');
        $this->postJson("/api/achats/$bon/envoyer")->assertOk()->assertJsonPath('statut', 'ENVOYEE');
        $this->postJson("/api/achats/$bon/recevoir")->assertOk()->assertJsonPath('statut', 'RECUE');

        // CUMP = (140 × 2,50 + 60 × 3) / 200 = 2,65
        $this->assertSame('200.0000', (string) $gel->fresh()->quantite);
        $this->assertSame('2.6500', (string) $gel->fresh()->cump);
    }

    public function test_connexion_par_section(): void
    {
        // Mêmes identifiants pour chaque section : la section choisie décide du compte et de ses droits
        foreach (['REC', 'HSK', 'CAI', 'MAG', 'DIR', 'ADM'] as $role) {
            $this->postJson('/api/auth/login', ['identifiant' => 'Admin', 'password' => 'Admin-123', 'role' => $role])
                ->assertOk()->assertJsonPath('user.role', $role);
        }
        $this->postJson('/api/auth/login', ['identifiant' => 'Admin', 'password' => 'mauvais', 'role' => 'REC'])
            ->assertStatus(401)->assertJsonPath('code', 'AUTH_FAILED');
        $this->postJson('/api/auth/login', ['identifiant' => 'Ayoub', 'password' => 'Admin-123', 'role' => 'CAI'])
            ->assertForbidden()->assertJsonPath('code', 'AUTH_WRONG_SECTION');
    }
}
