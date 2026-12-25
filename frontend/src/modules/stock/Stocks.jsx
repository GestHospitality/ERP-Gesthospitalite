import { useState } from 'react'
import { useAuth } from '../../auth/AuthContext'
import CrudPage from '../../ui/CrudPage'
import { Champ, Erreur, Fenetre, Indicateur, Onglets, Page, Tableau } from '../../ui/composants'
import { dateHeure, mad, nombre } from '../../ui/format'
import { useAction, useApi } from '../../ui/useApi'

const TYPES = { ENTREE: 'Entrée', SORTIE_MENAGE: 'Sortie ménage', PERTE: 'Perte' }

function FenetreMouvement({ type, produits, onFermer, onFait }) {
  const [d, setD] = useState(type === 'perte' ? { motif: 'CASSE' } : {})
  const { occupe, erreur, executer } = useAction()
  const maj = (k) => (e) => setD({ ...d, [k]: e.target.value })
  const valider = () =>
    executer((api) => api.post(type === 'perte' ? '/stocks/pertes' : '/stocks/entrees', d)).then(() => { onFait(); onFermer() }).catch(() => {})

  return (
    <Fenetre titre={type === 'perte' ? 'Déclarer une perte' : 'Entrée hors commande (inventaire)'} onFermer={onFermer}
      pied={<><span className="espace" /><button className="btn" onClick={onFermer}>Annuler</button><button className="btn btn-primaire" disabled={occupe} onClick={valider}>Valider</button></>}>
      <Erreur erreur={erreur} />
      <Champ label="Produit">
        <select value={d.produit_id ?? ''} onChange={maj('produit_id')}>
          <option value="">—</option>
          {produits.map((p) => <option key={p.id} value={p.id}>{p.libelle} ({nombre(p.quantite)} {p.unite} en stock)</option>)}
        </select>
      </Champ>
      <Champ label="Quantité"><input type="number" step="any" value={d.quantite ?? ''} onChange={maj('quantite')} /></Champ>
      {type === 'perte' ? (
        <>
          <Champ label="Motif">
            <select value={d.motif} onChange={maj('motif')}>
              {[['CASSE', 'Casse'], ['PERIME', 'Périmé'], ['VOL', 'Vol'], ['AUTRE', 'Autre']].map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </Champ>
          <Champ label="Commentaire"><input value={d.commentaire ?? ''} onChange={maj('commentaire')} /></Champ>
        </>
      ) : (
        <Champ label="Prix unitaire HT"><input type="number" step="any" value={d.prix_unitaire ?? ''} onChange={maj('prix_unitaire')} /></Champ>
      )}
    </Fenetre>
  )
}

const Fiches = () => (
  <CrudPage titre="Fiches produits" sousTitre="« Par ménage » : quantité proposée au contrôle d'une chambre (doublée pour une suite)" url="/produits"
    colonnes={[{ titre: 'Code', cle: 'code' }, { titre: 'Produit', cle: 'libelle' }, { titre: 'Catégorie', rendu: (p) => p.categorie?.libelle ?? '—' },
      { titre: 'Unité', cle: 'unite' }, { titre: 'Seuil', nombre: true, rendu: (p) => nombre(p.seuil_alerte) }, { titre: 'Par ménage', nombre: true, rendu: (p) => nombre(p.quantite_par_menage) }]}
    defaut={{ actif: true, quantite_par_menage: 0 }}
    champs={[{ cle: 'code', label: 'Code' }, { cle: 'libelle', label: 'Libellé' }, { cle: 'categorie_id', label: 'Catégorie', optionsUrl: '/categories-produits' },
      { cle: 'unite', label: 'Unité' }, { cle: 'seuil_alerte', label: "Seuil d'alerte", type: 'number' }, { cle: 'quantite_par_menage', label: 'Quantité par ménage', type: 'number' },
      { cle: 'actif', label: 'Actif', type: 'checkbox' }]} />
)

// Stocks : un seul magasin, quantités valorisées au coût moyen pondéré (CUMP).
export default function Stocks() {
  const { peut } = useAuth()
  const mag = peut('MAG')
  const [onglet, setOnglet] = useState('etat')
  const [alertes, setAlertes] = useState(false)
  const [fenetre, setFenetre] = useState(null)
  const { donnees: produits, recharger } = useApi('/produits', { params: { per_page: 300, alertes: alertes ? 1 : undefined } })
  const { donnees: mvts, recharger: rechargerMvts } = useApi(onglet === 'mouvements' ? '/stocks/mouvements' : null, { params: { per_page: 150 } })

  return (
    <Page titre="Stocks" sousTitre="Produits d'entretien et d'accueil, valorisés au coût moyen pondéré (CUMP)"
      actions={mag && <>
        <button className="btn" onClick={() => setFenetre('perte')}>Déclarer une perte</button>
        <button className="btn" onClick={() => setFenetre('entree')}>Entrée hors commande</button>
      </>}>
      {produits && (
        <div className="indicateurs">
          <Indicateur titre="Valeur du stock" valeur={mad(produits.meta.valeur_totale)} />
          <Indicateur titre="Produits" valeur={produits.meta.total} />
          <Indicateur titre="Sous le seuil d'alerte" valeur={produits.meta.alertes} ton={produits.meta.alertes ? 'danger' : 'ok'} detail="à commander" />
        </div>
      )}
      <Onglets actif={onglet} onChange={setOnglet} onglets={[['etat', 'État du stock'], ['mouvements', 'Mouvements'], ...(mag ? [['fiches', 'Fiches produits']] : [])]} />
      {onglet === 'etat' && (
        <>
          <label className="ligne"><input type="checkbox" style={{ width: 'auto' }} checked={alertes} onChange={(e) => setAlertes(e.target.checked)} /> Seulement les alertes</label>
          <div className="carte">
            <Tableau lignes={produits?.data}
              colonnes={[
                { titre: 'Produit', rendu: (p) => <><span className="gras">{p.libelle}</span> <span className="muet">{p.code}</span></> },
                { titre: 'Catégorie', rendu: (p) => p.categorie?.libelle ?? '—' },
                { titre: 'Quantité', nombre: true, rendu: (p) => <span className={p.en_alerte ? 'badge badge-danger' : ''}>{nombre(p.quantite)} {p.unite}</span> },
                { titre: 'Seuil', nombre: true, rendu: (p) => nombre(p.seuil_alerte) },
                { titre: 'CUMP', nombre: true, rendu: (p) => mad(p.cump) },
                { titre: 'Valeur', nombre: true, rendu: (p) => mad(p.valeur) },
              ]} />
          </div>
        </>
      )}
      {onglet === 'mouvements' && (
        <div className="carte">
          <Tableau lignes={mvts?.data}
            colonnes={[
              { titre: 'Date', rendu: (m) => dateHeure(m.created_at) },
              { titre: 'Type', rendu: (m) => <span className={`badge ${m.type === 'ENTREE' ? 'badge-ok' : m.type === 'PERTE' ? 'badge-danger' : 'badge-info'}`}>{TYPES[m.type]}</span> },
              { titre: 'Produit', rendu: (m) => m.produit.libelle },
              { titre: 'Quantité', nombre: true, rendu: (m) => `${m.type === 'ENTREE' ? '+' : '−'}${nombre(m.quantite)} ${m.produit.unite}` },
              { titre: 'Coût unitaire', nombre: true, rendu: (m) => mad(m.cout_unitaire) },
              { titre: 'Stock après', nombre: true, rendu: (m) => nombre(m.stock_apres) },
              { titre: 'Origine', rendu: (m) => (m.tache_menage ? `Ménage chambre ${m.tache_menage.chambre?.numero}` : m.origine) },
              { titre: 'Motif', rendu: (m) => m.motif ?? '' },
            ]} />
        </div>
      )}
      {onglet === 'fiches' && <Fiches />}
      {fenetre && <FenetreMouvement type={fenetre} produits={produits?.data ?? []} onFermer={() => setFenetre(null)} onFait={() => { recharger(); rechargerMvts() }} />}
    </Page>
  )
}
