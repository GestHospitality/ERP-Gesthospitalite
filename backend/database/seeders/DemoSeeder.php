<?php

namespace Database\Seeders;

use App\Models\Admin\CategorieProduit;
use App\Models\Admin\Parametre;
use App\Models\Admin\Role;
use App\Models\Admin\TypeChambre;
use App\Models\Hebergement\Chambre;
use App\Models\Hebergement\Client;
use App\Models\Housekeeping\AgentMenage;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Produit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Référentiel de démonstration de Guest Hospitality : rôles et comptes, paramètres, 20 chambres et suites,
 * clients, agents de ménage, produits d'accueil et d'entretien, fournisseurs. Stock vide (voir HistoriqueSeeder).
 */
class DemoSeeder extends Seeder
{
    /** Identifiants de démonstration, les mêmes pour chaque section (provisoire, demandé pour la démo). */
    public const IDENTIFIANT = 'Admin';

    public const MOT_DE_PASSE = 'Admin-123';

    /** Stock d'ouverture : code produit => [quantité, prix unitaire HT]. */
    public const STOCK_INITIAL = [
        'ENT-NETT' => [14, 38], 'ENT-DESINF' => [14, 45], 'ENT-VITRES' => [8, 32], 'ENT-SOL' => [4, 95], 'ENT-SACS' => [12, 18],
        'ACC-SAVON' => [180, 1.8], 'ACC-SHAMP' => [180, 2.5], 'ACC-GEL' => [140, 2.5], 'ACC-PAPIER' => [140, 3.2], 'ACC-MOUCH' => [50, 6],
        'LIN-LESSIVE' => [30, 22], 'CON-EAU' => [170, 3], 'CON-CAFE' => [260, 3.5], 'CON-THE' => [160, 0.8],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->rolesEtComptes();
            $this->parametres();
            $this->chambres();
            $this->clients();
            $this->agents();
            $this->produitsEtFournisseurs();
        });
    }

    private function rolesEtComptes(): void
    {
        foreach ([
            ['ADM', 'Administrateur', 'Accès complet à l\'application et gestion des utilisateurs.'],
            ['DIR', 'Directeur', 'Consultation des statistiques et supervision de l\'hôtel.'],
            ['REC', 'Réceptionniste', 'Clients, chambres et réservations ; consultation de l\'état des chambres.'],
            ['HSK', 'Gouvernante générale', 'Agents de ménage, attribution et contrôle des chambres.'],
            ['MAG', 'Magasinier', 'Stocks et approvisionnements.'],
            ['CAI', 'Caissier', 'Facturation et suivi des paiements.'],
        ] as [$code, $libelle, $description]) {
            Role::create(compact('code', 'libelle', 'description'));
        }

        foreach ([
            ['admin', 'Administrateur', 'ADM'], ['direction', 'Driss El Amrani', 'DIR'], ['reception', 'Salma Bennani', 'REC'],
            ['gouvernante', 'Khadija Ouali', 'HSK'], ['magasin', 'Hamid Ouazzani', 'MAG'], ['caisse', 'Imane Fassi', 'CAI'],
        ] as [$email, $nom, $role]) {
            User::create(['name' => $nom, 'identifiant' => self::IDENTIFIANT, 'email' => "$email@ghr.ma", 'password' => self::MOT_DE_PASSE, 'role' => $role]);
        }
        User::create(['name' => 'Ayoub Filali', 'identifiant' => 'Ayoub', 'email' => 'reception.nuit@ghr.ma', 'password' => self::MOT_DE_PASSE, 'role' => 'REC']);
    }

    private function parametres(): void
    {
        foreach ([
            ['nom_hotel', 'Nom de l\'hôtel', 'Guest Hospitality', 'TEXTE'],
            ['prix_petit_dejeuner', 'Option petit-déjeuner (par personne et par jour, TTC)', '80', 'MONTANT'],
            ['prix_dejeuner', 'Option déjeuner (par personne et par jour, TTC)', '150', 'MONTANT'],
            ['tva_hebergement', 'TVA sur l\'hébergement et les options', '10', 'POURCENT'],
            ['heure_arrivee', 'Heure d\'arrivée à partir de', '14:00', 'TEXTE'],
            ['heure_depart', 'Heure de départ avant', '12:00', 'TEXTE'],
        ] as [$cle, $libelle, $valeur, $type]) {
            Parametre::create(compact('cle', 'libelle', 'valeur', 'type'));
        }
    }

    private function chambres(): void
    {
        $types = [];
        foreach ([
            ['STD', 'Chambre standard', 'CHAMBRE', 2, 650, 'Lit double ou deux lits, salle de douche.'],
            ['SUP', 'Chambre supérieure', 'CHAMBRE', 2, 850, 'Plus grande, balcon, baignoire.'],
            ['FAM', 'Chambre familiale', 'CHAMBRE', 4, 1100, 'Lit double et deux lits simples.'],
            ['JS', 'Junior suite', 'SUITE', 3, 1500, 'Chambre et coin salon.'],
            ['STE', 'Suite prestige', 'SUITE', 4, 2400, 'Chambre, salon séparé et terrasse.'],
        ] as [$code, $libelle, $categorie, $capacite, $prix, $description]) {
            $types[$code] = TypeChambre::create(['code' => $code, 'libelle' => $libelle, 'categorie' => $categorie,
                'capacite' => $capacite, 'prix_nuit_ttc' => $prix, 'description' => $description])->id;
        }

        $plan = ['101' => 'STD', '102' => 'STD', '103' => 'STD', '104' => 'STD', '105' => 'STD', '106' => 'SUP', '107' => 'SUP', '108' => 'FAM',
            '201' => 'STD', '202' => 'STD', '203' => 'STD', '204' => 'SUP', '205' => 'SUP', '206' => 'SUP', '207' => 'FAM', '208' => 'FAM',
            '301' => 'JS', '302' => 'JS', '303' => 'STE', '304' => 'STE'];

        foreach ($plan as $numero => $type) {
            Chambre::create(['numero' => (string) $numero, 'etage' => intdiv((int) $numero, 100), 'type_id' => $types[$type],
                'etat' => (int) $numero === 206 ? 'HORS_SERVICE' : 'DISPONIBLE']);
        }
    }

    private function clients(): void
    {
        foreach ([
            ['Martin', 'Claire', 'France', '+33 6 12 34 56 78'], ['Schmidt', 'Jonas', 'Allemagne', '+49 151 2345 678'],
            ['Alaoui', 'Mehdi', 'Maroc', '+212 661 23 45 67'], ['Garcia', 'Lucía', 'Espagne', '+34 612 345 678'],
            ['Benali', 'Yasmine', 'Maroc', '+212 662 98 76 54'], ['Rossi', 'Marco', 'Italie', '+39 347 123 4567'],
            ['Dubois', 'Julien', 'France', '+33 7 98 76 54 32'], ['Haddad', 'Leila', 'Tunisie', '+216 20 123 456'],
            ['Smith', 'Oliver', 'Royaume-Uni', '+44 7700 900123'], ['Tazi', 'Amine', 'Maroc', '+212 663 11 22 33'],
            ['Moreau', 'Camille', 'France', '+33 6 45 67 89 01'], ['El Idrissi', 'Nadia', 'Maroc', '+212 664 55 66 77'],
            ['Van Dijk', 'Sanne', 'Pays-Bas', '+31 6 1234 5678'], ['Chraibi', 'Omar', 'Maroc', '+212 665 44 33 22'],
            ['Lopez', 'Diego', 'Espagne', '+34 699 876 543'], ['Kowalski', 'Anna', 'Pologne', '+48 512 345 678'],
        ] as $i => [$nom, $prenom, $pays, $tel]) {
            $email = strtolower(str_replace([' ', 'í'], ['', 'i'], "$prenom.$nom")).'@example.com';
            Client::create(['nom' => $nom, 'prenom' => $prenom, 'nationalite' => $pays, 'telephone' => $tel, 'email' => $email,
                'piece_identite' => strtoupper(substr($pays, 0, 2)).(512340 + $i * 137)]);
        }
    }

    private function agents(): void
    {
        foreach ([['Lahlou', 'Fatima', true, '+212 661 40 21 08'], ['Sqalli', 'Rachida', true, '+212 662 18 77 30'],
            ['Idrissi', 'Samira', true, '+212 663 52 09 64'], ['Kabbaj', 'Zineb', true, '+212 664 90 13 47'],
            ['Bennis', 'Youssef', true, '+212 665 27 68 15'], ['Tahiri', 'Malika', false, '+212 666 31 84 52']] as [$nom, $prenom, $actif, $tel]) {
            AgentMenage::create(['nom' => $nom, 'prenom' => $prenom, 'actif' => $actif, 'telephone' => $tel]);
        }
    }

    private function produitsEtFournisseurs(): void
    {
        $cat = [];
        foreach (['Produits d\'entretien', 'Produits d\'accueil (salle de bain)', 'Linge et blanchisserie', 'Consommables en chambre'] as $libelle) {
            $cat[$libelle] = CategorieProduit::create(['libelle' => $libelle])->id;
        }

        // code, libellé, catégorie, unité, seuil d'alerte, quantité utilisée par ménage
        foreach ([
            ['ENT-NETT', 'Nettoyant multi-surfaces 1 L', 'Produits d\'entretien', 'flacon', 6, 0.1],
            ['ENT-DESINF', 'Désinfectant sanitaires 1 L', 'Produits d\'entretien', 'flacon', 6, 0.1],
            ['ENT-VITRES', 'Produit vitres 750 ml', 'Produits d\'entretien', 'flacon', 4, 0.05],
            ['ENT-SOL', 'Détergent sols 5 L', 'Produits d\'entretien', 'bidon', 2, 0.02],
            ['ENT-SACS', 'Sacs poubelle (rouleau de 20)', 'Produits d\'entretien', 'rouleau', 5, 0.1],
            ['ACC-SAVON', 'Savon invité 30 g', 'Produits d\'accueil (salle de bain)', 'unité', 60, 2],
            ['ACC-SHAMP', 'Shampooing 30 ml', 'Produits d\'accueil (salle de bain)', 'unité', 60, 2],
            ['ACC-GEL', 'Gel douche 30 ml', 'Produits d\'accueil (salle de bain)', 'unité', 60, 2],
            ['ACC-PAPIER', 'Papier toilette', 'Produits d\'accueil (salle de bain)', 'rouleau', 48, 2],
            ['ACC-MOUCH', 'Boîte de mouchoirs', 'Produits d\'accueil (salle de bain)', 'boîte', 15, 0.5],
            ['LIN-LESSIVE', 'Lessive linge', 'Linge et blanchisserie', 'kg', 10, 0.4],
            ['CON-EAU', 'Eau minérale d\'accueil 50 cl', 'Consommables en chambre', 'bouteille', 48, 2],
            ['CON-CAFE', 'Capsules de café', 'Consommables en chambre', 'capsule', 60, 4],
            ['CON-THE', 'Sachets de thé', 'Consommables en chambre', 'sachet', 40, 2],
        ] as [$code, $libelle, $categorie, $unite, $seuil, $parMenage]) {
            Produit::create(['code' => $code, 'libelle' => $libelle, 'categorie_id' => $cat[$categorie], 'unite' => $unite,
                'seuil_alerte' => $seuil, 'quantite_par_menage' => $parMenage]);
        }

        foreach ([
            ['Hygiène Pro Maroc', 'Rachid Amrani', '+212 522 40 11 22', 'commandes@hygienepro.example'],
            ['Atlas Amenities', 'Sara Bennani', '+212 522 31 45 67', 'ventes@atlas-amenities.example'],
            ['Distribution Al Wafa', 'Karim Tazi', '+212 537 70 80 90', 'contact@alwafa-distribution.example'],
            ['Blanchisserie du Nord', 'Hassan Berrada', '+212 539 33 22 11', 'pro@blanchisserie-nord.example'],
        ] as $i => [$nom, $contact, $tel, $email]) {
            Fournisseur::create(['nom' => $nom, 'contact' => $contact, 'telephone' => $tel, 'email' => $email, 'ice' => sprintf('0015%011d', 4821 + $i * 913)]);
        }
    }
}
