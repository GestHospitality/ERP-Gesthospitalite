import { useState } from 'react'
import { Champ, Erreur, Fenetre, Onglets, Page, Statut, Tableau } from '../../ui/composants'
import { date, mad, nombre } from '../../ui/format'
import { useAction, useApi } from '../../ui/useApi'

function NouveauBon({ onFermer, onCree }) {
  const { donnees: fournisseurs } = useApi('/fournisseurs', { params: { per_page: 200 } })
  const { donnees: produits } = useApi('/produits', { params: { per_page: 300 } })
  const { donnees: aCommander } = useApi('/stocks/a-commander')
  const [entete, setEntete] = useState({})
  const [lignes, setLignes] = useState([{ produit_id: '', quantite: '', prix_unitaire_ht: '' }])
  const { occupe, erreur, executer } = useAction()

  const total = lignes.reduce((t, l) => t + Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0), 0)
  const majLigne = (i, k, v) => setLignes(lignes.map((l, j) => (j === i ? { ...l, [k]: v } : l)))
  const suggerer = () =>
    setLignes(aCommander.data.map((a) => ({ produit_id: a.produit.id, quantite: Math.max(1, Number(a.suggestion)), prix_unitaire_ht: Number(a.dernier_prix).toFixed(2) })))

  const creer = () =>
    executer((api) => api.post('/achats', { ...entete, lignes: lignes.filter((l) => l.produit_id) })).then((r) => { onCree(r.data.id); onFermer() }).catch(() => {})

  return (
    <Fenetre titre="Nouveau bon de commande" large onFermer={onFermer}
      pied={<><span className="gras">Total HT : {mad(total)}</span><span className="espace" /><button className="btn" onClick={onFermer}>Annuler</button>
        <button className="btn btn-primaire" disabled={occupe} onClick={creer}>Créer le bon</button></>}>
      <Erreur erreur={erreur} />
      <div className="formulaire-2">
        <Champ label="Fournisseur">
          <select value={entete.fournisseur_id ?? ''} onChange={(e) => setEntete({ ...entete, fournisseur_id: e.target.value })}>
            <option value="">—</option>{(fournisseurs?.data ?? []).map((f) => <option key={f.id} value={f.id}>{f.nom}</option>)}
          </select>
        </Champ>
      </div>
      {aCommander?.data?.length > 0 && (
        <div className="alerte alerte-ok">
          {aCommander.data.length} produit(s) sous le seuil d'alerte.
          <button className="btn btn-petit" style={{ fontSize: '0.85rem', marginLeft: 'auto' }} onClick={suggerer}>Les ajouter</button>
        </div>
      )}
      <table className="tableau">
        <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire HT</th><th className="nombre">Montant</th><th /></tr></thead>
        <tbody>
          {lignes.map((l, i) => (
            <tr key={i}>
              <td>
                <select value={l.produit_id} onChange={(e) => majLigne(i, 'produit_id', e.target.value)}>
                  <option value="">—</option>{(produits?.data ?? []).map((a) => <option key={a.id} value={a.id}>{a.libelle} ({a.unite})</option>)}
                </select>
              </td>
              <td><input type="number" step="any" value={l.quantite} onChange={(e) => majLigne(i, 'quantite', e.target.value)} /></td>
              <td><input type="number" step="any" value={l.prix_unitaire_ht} onChange={(e) => majLigne(i, 'prix_unitaire_ht', e.target.value)} /></td>
              <td className="nombre">{mad(Number(l.quantite || 0) * Number(l.prix_unitaire_ht || 0))}</td>
              <td><button className="btn-lien" onClick={() => setLignes(lignes.filter((_, j) => j !== i))}>✕</button></td>
            </tr>
          ))}
        </tbody>
      </table>
      <button className="btn" onClick={() => setLignes([...lignes, { produit_id: '', quantite: '', prix_unitaire_ht: '' }])}>+ Ligne</button>
    </Fenetre>
  )
}

function DetailBon({ id, onFermer, onChange }) {
  const { donnees: b, recharger } = useApi(`/achats/${id}`)
  const { occupe, erreur, executer } = useAction()
  const [recues, setRecues] = useState({})
  if (!b) return null
  const agir = (action, corps) => executer((api) => api.post(`/achats/${id}/${action}`, corps)).then(() => { recharger(); onChange() }).catch(() => {})
  const modifiable = ['BROUILLON', 'ENVOYEE'].includes(b.statut)

  return (
    <Fenetre titre={`Bon de commande ${b.numero}`} large onFermer={onFermer}
      pied={<>
        {modifiable && <button className="btn btn-danger" disabled={occupe} onClick={() => agir('annuler')}>Annuler le bon</button>}
        <span className="espace" />
        {b.statut === 'BROUILLON' && <button className="btn" disabled={occupe} onClick={() => agir('envoyer')}>Marquer envoyé</button>}
        {modifiable && <button className="btn btn-primaire" disabled={occupe} onClick={() => agir('recevoir', { quantites: Object.fromEntries(Object.entries(recues).filter(([, v]) => v !== '')) })}>Réceptionner la livraison</button>}
      </>}>
      <div className="ligne">
        <Statut valeur={b.statut} />
        <span>{b.fournisseur.nom}</span><span className="muet">· commandé le {date(b.date_commande)}</span>
      </div>
      <Erreur erreur={erreur} />
      <table className="tableau">
        <thead><tr><th>Produit</th><th className="nombre">Commandé</th><th className="nombre">Reçu</th><th className="nombre">Prix HT</th><th className="nombre">Montant HT</th></tr></thead>
        <tbody>
          {b.lignes.map((l) => (
            <tr key={l.id}>
              <td>{l.produit.libelle}</td>
              <td className="nombre">{nombre(l.quantite)} {l.produit.unite}</td>
              <td className="nombre">
                {modifiable ? (
                  <input type="number" step="any" style={{ width: 100 }} placeholder={nombre(l.quantite)} value={recues[l.id] ?? ''}
                    onChange={(e) => setRecues({ ...recues, [l.id]: e.target.value })} />
                ) : nombre(l.quantite_recue)}
              </td>
              <td className="nombre">{mad(l.prix_unitaire_ht)}</td>
              <td className="nombre">{mad(l.quantite * l.prix_unitaire_ht)}</td>
            </tr>
          ))}
        </tbody>
        <tfoot><tr><td colSpan={4} className="nombre gras">Total HT</td><td className="nombre gras">{mad(b.total_ht)}</td></tr></tfoot>
      </table>
      {modifiable && <p className="muet">À la réception, chaque produit entre en stock au prix d'achat et son CUMP est recalculé. Laissez « Reçu » vide si tout est livré.</p>}
    </Fenetre>
  )
}

export default function Achats() {
  const [statut, setStatut] = useState('')
  const [nouveau, setNouveau] = useState(false)
  const [ouvert, setOuvert] = useState(null)
  const { donnees, recharger } = useApi('/achats', { params: { statut: statut || undefined } })

  return (
    <Page titre="Achats" sousTitre="Bons de commande fournisseurs et réception des livraisons"
      actions={<button className="btn btn-primaire" onClick={() => setNouveau(true)}>+ Bon de commande</button>}>
      <Onglets actif={statut} onChange={setStatut} onglets={[['', 'Tous'], ['BROUILLON', 'Brouillons'], ['ENVOYEE', 'En attente de livraison'], ['RECUE', 'Reçus']]} />
      <div className="carte">
        <Tableau
          lignes={donnees?.data}
          onClic={(b) => setOuvert(b.id)}
          colonnes={[
            { titre: 'N°', cle: 'numero' },
            { titre: 'Date', rendu: (b) => date(b.date_commande) },
            { titre: 'Fournisseur', rendu: (b) => b.fournisseur.nom },
            { titre: 'Lignes', nombre: true, cle: 'lignes_count' },
            { titre: 'Statut', rendu: (b) => <Statut valeur={b.statut} /> },
            { titre: 'Total HT', nombre: true, rendu: (b) => mad(b.total_ht) },
          ]}
        />
      </div>
      {nouveau && <NouveauBon onFermer={() => setNouveau(false)} onCree={(id) => { recharger(); setOuvert(id) }} />}
      {ouvert && <DetailBon id={ouvert} onFermer={() => setOuvert(null)} onChange={recharger} />}
    </Page>
  )
}
