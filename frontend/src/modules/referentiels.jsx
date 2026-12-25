import { useState } from 'react'
import CrudPage from '../ui/CrudPage'
import { Erreur, Page, Statut, Tableau } from '../ui/composants'
import { mad, nombre } from '../ui/format'
import { useAction, useApi } from '../ui/useApi'

// Écrans de saisie simples, tous construits sur CrudPage.

export const Fournisseurs = () => (
  <CrudPage titre="Fournisseurs" url="/fournisseurs"
    colonnes={[{ titre: 'Nom', cle: 'nom' }, { titre: 'Contact', cle: 'contact' }, { titre: 'Téléphone', cle: 'telephone' }, { titre: 'Email', cle: 'email' }, { titre: 'ICE', cle: 'ice' }]}
    champs={[{ cle: 'nom', label: 'Raison sociale' }, { cle: 'contact', label: 'Contact' }, { cle: 'telephone', label: 'Téléphone' }, { cle: 'email', label: 'Email', type: 'email' }, { cle: 'ice', label: 'ICE' }]} />
)

export const Clients = () => (
  <CrudPage titre="Clients" sousTitre="Fiches clients de l'hôtel" url="/clients"
    colonnes={[{ titre: 'Nom', rendu: (c) => `${c.nom} ${c.prenom ?? ''}` }, { titre: 'Nationalité', cle: 'nationalite' }, { titre: 'Téléphone', cle: 'telephone' }, { titre: 'Email', cle: 'email' },
      { titre: 'Pièce', cle: 'piece_identite' }, { titre: 'Séjours', nombre: true, cle: 'reservations_count' }]}
    champs={[{ cle: 'nom', label: 'Nom' }, { cle: 'prenom', label: 'Prénom' }, { cle: 'telephone', label: 'Téléphone' }, { cle: 'email', label: 'Email', type: 'email' },
      { cle: 'nationalite', label: 'Nationalité' }, { cle: 'piece_identite', label: "Pièce d'identité" }, { cle: 'adresse', label: 'Adresse' }]} />
)

export const Chambres = () => (
  <CrudPage titre="Chambres" sousTitre="L'état suit le séjour et le ménage ; seule la mise hors service se fait ici" url="/chambres"
    colonnes={[{ titre: 'Chambre', cle: 'numero' }, { titre: 'Étage', cle: 'etage' }, { titre: 'Type', rendu: (c) => c.type.libelle },
      { titre: 'Capacité', rendu: (c) => `${c.type.capacite} pers.` }, { titre: 'Prix / nuit', nombre: true, rendu: (c) => mad(c.type.prix_nuit_ttc) }, { titre: 'État', rendu: (c) => <Statut valeur={c.etat} /> }]}
    defaut={{ etat: 'DISPONIBLE' }}
    champs={[{ cle: 'numero', label: 'Numéro' }, { cle: 'etage', label: 'Étage', type: 'number' }, { cle: 'type_id', label: 'Type', optionsUrl: '/types-chambre' },
      { cle: 'etat', label: 'État', options: [['DISPONIBLE', 'Disponible'], ['HORS_SERVICE', 'Hors service']] }]} />
)

export const TypesChambre = () => (
  <CrudPage titre="Types de chambres et tarifs" url="/types-chambre"
    colonnes={[{ titre: 'Code', cle: 'code' }, { titre: 'Libellé', cle: 'libelle' }, { titre: 'Catégorie', rendu: (t) => (t.categorie === 'SUITE' ? 'Suite' : 'Chambre') },
      { titre: 'Capacité', cle: 'capacite' }, { titre: 'Chambres', nombre: true, cle: 'chambres_count' }, { titre: 'Prix / nuit TTC', nombre: true, rendu: (t) => mad(t.prix_nuit_ttc) }]}
    defaut={{ categorie: 'CHAMBRE' }}
    champs={[{ cle: 'code', label: 'Code' }, { cle: 'libelle', label: 'Libellé' }, { cle: 'categorie', label: 'Catégorie', options: [['CHAMBRE', 'Chambre'], ['SUITE', 'Suite']] },
      { cle: 'capacite', label: 'Capacité', type: 'number' }, { cle: 'prix_nuit_ttc', label: 'Prix par nuit TTC', type: 'number' }, { cle: 'description', label: 'Description' }]} />
)

export const Categories = () => (
  <CrudPage titre="Catégories de produits" url="/categories-produits"
    colonnes={[{ titre: 'Catégorie', cle: 'libelle' }, { titre: 'Produits', nombre: true, cle: 'produits_count' }]}
    champs={[{ cle: 'libelle', label: 'Libellé' }]} />
)

export const Agents = () => (
  <CrudPage titre="Agents de ménage" sousTitre="Liste tenue par la gouvernante générale (les agents n'ont pas de compte)" url="/agents-menage"
    colonnes={[{ titre: 'Nom', rendu: (a) => `${a.prenom} ${a.nom}` }, { titre: 'Téléphone', cle: 'telephone' },
      { titre: 'En cours', nombre: true, cle: 'en_cours' }, { titre: "Faites aujourd'hui", nombre: true, cle: 'faites_aujourdhui' },
      { titre: 'Actif', rendu: (a) => (a.actif ? <span className="badge badge-ok">Oui</span> : <span className="badge badge-danger">Non</span>) }]}
    defaut={{ actif: true }}
    champs={[{ cle: 'prenom', label: 'Prénom' }, { cle: 'nom', label: 'Nom' }, { cle: 'telephone', label: 'Téléphone' }, { cle: 'actif', label: 'Actif', type: 'checkbox' }]} />
)

export function Utilisateurs() {
  const { donnees: roles } = useApi('/roles')
  const options = (roles?.data ?? []).map((r) => [r.code, r.libelle])
  return (
    <>
      <CrudPage titre="Utilisateurs et rôles" sousTitre="Le rôle décide des écrans et des actions permises" url="/utilisateurs"
        colonnes={[{ titre: 'Nom', cle: 'name' }, { titre: "Nom d'utilisateur", cle: 'identifiant' }, { titre: 'Email', cle: 'email' }, { titre: 'Rôle', rendu: (u) => <span className="badge badge-accent">{options.find((r) => r[0] === u.role)?.[1] ?? u.role}</span> },
          { titre: 'Actif', rendu: (u) => (u.actif ? <span className="badge badge-ok">Oui</span> : <span className="badge badge-danger">Non</span>) }]}
        defaut={{ role: 'REC', actif: true }}
        champs={[{ cle: 'name', label: 'Nom' }, { cle: 'identifiant', label: "Nom d'utilisateur (unique dans la section)" }, { cle: 'email', label: 'Email', type: 'email' }, { cle: 'role', label: 'Rôle', options },
          { cle: 'password', label: 'Mot de passe (vide = inchangé)', type: 'password' }, { cle: 'actif', label: 'Compte actif', type: 'checkbox' }]} />
      <section className="page" style={{ paddingTop: 0 }}>
        <div className="carte carte-corps">
          <h2>Les six rôles</h2>
          <Tableau lignes={roles?.data} colonnes={[{ titre: 'Code', cle: 'code' }, { titre: 'Rôle', cle: 'libelle' }, { titre: 'Peut…', cle: 'description' }]} />
        </div>
      </section>
    </>
  )
}

function LigneParametre({ p, onFait }) {
  const [valeur, setValeur] = useState(p.valeur)
  const { occupe, erreur, executer } = useAction()
  const enregistrer = () => executer((api) => api.put(`/parametres/${p.cle}`, { valeur })).then(onFait).catch(() => {})
  return (
    <tr>
      <td>{p.libelle}<Erreur erreur={erreur} /></td>
      <td>
        <div className="ligne">
          <input value={valeur} onChange={(e) => setValeur(e.target.value)} style={{ width: 200 }} />
          <span className="muet">{p.type === 'MONTANT' ? 'MAD' : p.type === 'POURCENT' ? '%' : ''}</span>
          {valeur !== p.valeur && <button className="btn btn-primaire" disabled={occupe} onClick={enregistrer}>Enregistrer</button>}
        </div>
      </td>
      <td className="muet">{p.type === 'MONTANT' ? mad(p.valeur) : p.type === 'POURCENT' ? `${nombre(p.valeur)} %` : p.valeur}</td>
    </tr>
  )
}

export function Parametres() {
  const { donnees, recharger } = useApi('/parametres')
  return (
    <Page titre="Paramètres" sousTitre="Prix des options repas, TVA et informations de l'hôtel. Un changement s'applique aux nouvelles réservations.">
      <div className="carte">
        <table className="tableau">
          <thead><tr><th>Paramètre</th><th>Valeur</th><th>Actuel</th></tr></thead>
          <tbody>{(donnees?.data ?? []).map((p) => <LigneParametre key={`${p.cle}-${p.valeur}`} p={p} onFait={recharger} />)}</tbody>
        </table>
      </div>
    </Page>
  )
}
