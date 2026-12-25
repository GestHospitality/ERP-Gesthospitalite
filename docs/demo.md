# Démonstration – Guest Hospitality

Préparer la base (vide puis remplit deux semaines d'activité simulée) :

```powershell
cd backend
php artisan migrate:fresh --seed
php artisan serve --no-reload
```

Dans un deuxième terminal : `cd frontend` puis `npm.cmd run dev`, et ouvrir <http://localhost:5173>.
La page de connexion fait d'abord choisir la section (Réceptionniste, Caissier…), puis demande le nom d'utilisateur et le mot de passe. Pour la démo, toutes les sections acceptent `Admin` / `Admin-123`.

## Scénario de la démarche (environ 10 minutes)

1. **Réceptionniste** : *Planning et réservations* → « + Réservation ». Choisir les dates, une chambre libre, cocher l'option petit-déjeuner, choisir un client. L'estimation du prix s'affiche ; la réservation est **confirmée**.
2. **Réceptionniste** : ouvrir une arrivée du jour dont la chambre n'est pas prête → « Enregistrer l'arrivée » est refusé (RG-M1-04) : la chambre doit d'abord être préparée.
3. **Gouvernante générale** : *Chambres à préparer*. La chambre attendue est marquée « Client attendu ». Attribuer à un agent, puis « L'agent a terminé », puis « Contrôler » : les produits utilisés sont proposés, « Conforme » remet la chambre **Disponible**.
4. **Magasinier** ou **gouvernante générale** : *Stocks* → onglet *Mouvements* : la sortie « Ménage chambre … » apparaît, le stock a baissé (jamais en négatif : RG-M3-02).
5. **Réceptionniste** : l'arrivée passe maintenant. Pour un client qui part, « Départ : préparer la facture » : nuitées + option petit-déjeuner.
6. **Caissier** : *Factures et paiements* → la facture → « Carte bancaire ». **Réceptionniste** : « Clôturer le séjour » (refusé tant que la facture n'est pas payée).
7. **Gouvernante générale** : la chambre libérée est revenue « À nettoyer » ; même cycle jusqu'à « Disponible ».
8. **Directeur** : *Tableau de bord* : taux d'occupation, chiffre d'affaires, encaissé, reste à encaisser, ménage, alertes de stock.

À montrer aussi : **Magasinier** → *Commandes fournisseurs* (un bon envoyé à réceptionner, le CUMP se recalcule) ; **Administrateur** → *Paramètres* (prix des options repas, TVA) et *Utilisateurs et rôles*.

## État de la base au démarrage

- 20 chambres (5 types dont 2 suites), une hors service ; une douzaine de clients en séjour.
- Arrivées du jour, dont une chambre encore occupée par un client qui part ; départs à traiter, dont une facture à encaisser.
- Des tâches de ménage à chaque étape ; trois produits sous le seuil d'alerte ; une commande fournisseur en attente de livraison.
