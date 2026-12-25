import Achats from './modules/achats/Achats'
import TableauDeBord from './modules/direction/TableauDeBord'
import Factures from './modules/facturation/Factures'
import Reception from './modules/hebergement/Reception'
import Housekeeping from './modules/housekeeping/Housekeeping'
import { Agents, Categories, Chambres, Clients, Fournisseurs, Parametres, TypesChambre, Utilisateurs } from './modules/referentiels'
import Stocks from './modules/stock/Stocks'

// Menu de l'ERP : chaque écran, son module et les rôles qui le voient (l'administrateur voit tout).
// ADM administrateur, DIR directeur, REC réceptionniste, HSK gouvernante générale, MAG magasinier, CAI caissier.
export const ROUTES = [
  { chemin: 'tableau-de-bord', titre: 'Tableau de bord', icone: '📊', section: 'Direction', roles: ['DIR'], ecran: TableauDeBord },

  { chemin: 'reception', titre: 'Planning et réservations', icone: '🛏️', section: 'M1 Clients et réservations', roles: ['REC', 'DIR'], ecran: Reception },
  { chemin: 'clients', titre: 'Clients', icone: '👤', section: 'M1 Clients et réservations', roles: ['REC', 'DIR'], ecran: Clients },

  { chemin: 'gouvernante', titre: 'Chambres à préparer', icone: '🧹', section: 'M2 Gouvernante générale', roles: ['HSK', 'REC', 'DIR'], ecran: Housekeeping },
  { chemin: 'agents', titre: 'Agents de ménage', icone: '👥', section: 'M2 Gouvernante générale', roles: ['HSK'], ecran: Agents },

  { chemin: 'stocks', titre: 'Stocks', icone: '📦', section: 'M3 Stocks et approvisionnement', roles: ['MAG', 'HSK', 'DIR'], ecran: Stocks },
  { chemin: 'achats', titre: 'Commandes fournisseurs', icone: '🧾', section: 'M3 Stocks et approvisionnement', roles: ['MAG', 'DIR'], ecran: Achats },
  { chemin: 'fournisseurs', titre: 'Fournisseurs', icone: '🚚', section: 'M3 Stocks et approvisionnement', roles: ['MAG', 'DIR'], ecran: Fournisseurs },

  { chemin: 'factures', titre: 'Factures et paiements', icone: '💳', section: 'M4 Facturation', roles: ['CAI', 'REC', 'DIR'], ecran: Factures },

  { chemin: 'utilisateurs', titre: 'Utilisateurs et rôles', icone: '🔑', section: 'M0 Administration', roles: [], ecran: Utilisateurs },
  { chemin: 'chambres', titre: 'Chambres', icone: '🚪', section: 'M0 Administration', roles: [], ecran: Chambres },
  { chemin: 'types-chambre', titre: 'Types et tarifs', icone: '🏷️', section: 'M0 Administration', roles: [], ecran: TypesChambre },
  { chemin: 'categories', titre: 'Catégories de produits', icone: '🗂️', section: 'M0 Administration', roles: [], ecran: Categories },
  { chemin: 'parametres', titre: 'Paramètres', icone: '⚙️', section: 'M0 Administration', roles: [], ecran: Parametres },
]
