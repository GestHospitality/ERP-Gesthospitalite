import { useState } from 'react'
import { useAuth } from '../../auth/AuthContext'
import { Champ, Erreur, Fenetre, Page, Squelette, Statut } from '../../ui/composants'
import { ajouterJours, date, isoJour, mad } from '../../ui/format'
import { useAction, useApi } from '../../ui/useApi'
import FenetreFacture from '../facturation/FenetreFacture'

const JOURS = 14

// Les étapes du séjour vues par la réception, dans l'ordre de la démarche.
function Etapes({ r }) {
  const facture = r.facture
  const etapes = [
    ['Réservée', true],
    ['Client arrivé', ['EN_COURS', 'TERMINEE'].includes(r.statut)],
    ['Facture prête', !!facture],
    ['Payée', facture?.statut === 'PAYEE'],
    ['Séjour clôturé', r.statut === 'TERMINEE'],
  ]
  if (r.statut === 'ANNULEE') return null
  return (
    <ol className="etapes">
      {etapes.map(([l, fait]) => <li key={l} className={fait ? 'fait' : ''}>{l}</li>)}
    </ol>
  )
}

function FenetreReservation({ id, onFermer, onChange }) {
  const { peut } = useAuth()
  const { donnees: r, recharger } = useApi(`/reservations/${id}`)
  const { occupe, erreur, setErreur, executer } = useAction()
  const [factureId, setFactureId] = useState(null)
  if (!r) return null
  const rec = peut('REC')

  const agir = (action) =>
    executer((api) => api.post(`/reservations/${id}/${action}`)).then((res) => {
      recharger()
      onChange()
      if (action === 'facturer') setFactureId(res.data.id)
    }).catch(() => {})

  const chambrePrete = r.chambre.etat === 'DISPONIBLE'
  const options = [r.petit_dejeuner && `Petit-déjeuner (${mad(r.prix_petit_dejeuner)}/pers./jour)`, r.dejeuner && `Déjeuner (${mad(r.prix_dejeuner)}/pers./jour)`].filter(Boolean)

  return (
    <Fenetre titre={`Réservation ${r.numero}`} large onFermer={onFermer}
      pied={rec && <>
        {r.statut === 'CONFIRMEE' && <button className="btn btn-danger" disabled={occupe} onClick={() => agir('annuler')}>Annuler la réservation</button>}
        <span className="espace" />
        {r.statut === 'CONFIRMEE' && <button className="btn btn-primaire" disabled={occupe} onClick={() => agir('arrivee')}>Enregistrer l'arrivée</button>}
        {r.statut === 'EN_COURS' && !r.facture && <button className="btn btn-primaire" disabled={occupe} onClick={() => agir('facturer')}>Départ : préparer la facture</button>}
        {r.facture && <button className="btn" onClick={() => setFactureId(r.facture.id)}>Voir la facture</button>}
        {r.statut === 'EN_COURS' && r.facture && <button className="btn btn-primaire" disabled={occupe} onClick={() => agir('cloturer')}>Clôturer le séjour</button>}
      </>}>
      <Erreur erreur={erreur} onFermer={() => setErreur(null)} />
      <Etapes r={r} />
      <div className="ligne">
        <Statut valeur={r.statut} />
        <strong>{r.client.prenom} {r.client.nom}</strong>
        <span className="muet">{r.client.nationalite} · {r.client.telephone} · pièce {r.client.piece_identite}</span>
      </div>
      <div className="indicateurs">
        <div className="indicateur carte"><span className="muet">Chambre</span><strong>{r.chambre.numero}</strong><small className="muet">{r.chambre.type.libelle} · <Statut valeur={r.chambre.etat} /></small></div>
        <div className="indicateur carte"><span className="muet">Séjour</span><strong style={{ fontSize: '1.05rem' }}>{date(r.date_arrivee)} → {date(r.date_depart)}</strong><small className="muet">{r.nuits} nuit(s), {r.adultes} adulte(s){r.enfants ? `, ${r.enfants} enfant(s)` : ''}</small></div>
        <div className="indicateur carte"><span className="muet">Prix par nuit</span><strong>{mad(r.prix_nuit_ttc)}</strong><small className="muet">{options.length ? options.join(' · ') : 'Sans option repas'}</small></div>
      </div>
      {r.statut === 'CONFIRMEE' && !chambrePrete && (
        <div className="alerte alerte-attention">La chambre {r.chambre.numero} n'est pas encore prête. L'arrivée sera possible quand la gouvernante générale l'aura contrôlée et remise « Disponible ».</div>
      )}
      {r.statut === 'EN_COURS' && r.facture?.statut === 'A_PAYER' && (
        <div className="alerte alerte-attention">Facture {r.facture.numero} en attente de paiement à la caisse ({mad(r.facture.total_ttc)}). Le séjour pourra être clôturé une fois la facture payée.</div>
      )}
      {r.statut === 'TERMINEE' && <p className="muet">Séjour clôturé. La chambre est passée « À nettoyer » et une tâche a été créée pour la gouvernante générale.</p>}
      {factureId && <FenetreFacture factureId={factureId} onFermer={() => setFactureId(null)} onPayee={() => { recharger(); onChange() }} />}
    </Fenetre>
  )
}

// Choix de la chambre en deux temps : d'abord le type (avec le nombre de chambres libres), puis la chambre.
function ChoixChambre({ libres, types, chambreId, personnes, nuits, repasParNuit, onChoisir }) {
  const choisie = libres?.find((c) => String(c.id) === String(chambreId))
  const [typeChoisi, setTypeId] = useState(undefined)
  if (!libres || !types) return <Squelette lignes={3} />

  // Arrivée depuis une case du planning : la chambre est déjà choisie, on ouvre directement son type
  const typeId = typeChoisi === undefined ? choisie?.type_id : typeChoisi
  const type = types.find((t) => t.id === typeId)
  const total = (t) => nuits * Number(t.prix_nuit_ttc) + personnes * nuits * repasParNuit

  if (!type) {
    return (
      <div className="choix-chambre">
        <span className="champ">Type de chambre · {libres.length} chambres libres sur la période</span>
        <div className="types-chambre">
          {types.map((t) => {
            const n = libres.filter((c) => c.type_id === t.id).length
            const tropPetite = personnes > t.capacite
            return (
              <button key={t.id} type="button" className="type-carte" disabled={!n || tropPetite} onClick={() => setTypeId(t.id)}>
                <div className="ligne"><strong>{t.libelle}</strong><span className="espace" />{t.categorie === 'SUITE' && <span className="badge badge-accent">Suite</span>}</div>
                <small className="muet">Jusqu'à {t.capacite} pers.{t.description ? ` · ${t.description}` : ''}</small>
                <div className="type-prix">{mad(t.prix_nuit_ttc)}<small> / nuit</small></div>
                <span className={`badge ${n ? 'badge-ok' : 'badge-danger'}`}>{n ? `${n} disponible${n > 1 ? 's' : ''}` : 'Complet'}</span>
                {tropPetite && n > 0 && <small className="muet">Trop petite pour {personnes} personnes</small>}
              </button>
            )
          })}
        </div>
      </div>
    )
  }

  const chambres = libres.filter((c) => c.type_id === type.id)
  return (
    <div className="choix-chambre">
      <div className="ligne">
        <button type="button" className="btn-lien" onClick={() => { setTypeId(null); onChoisir(null) }}>← Autres types</button>
        <span className="champ">{type.libelle} · {mad(type.prix_nuit_ttc)} / nuit · {chambres.length} libre{chambres.length > 1 ? 's' : ''}</span>
      </div>
      <div className="chambres-libres">
        {chambres.map((c) => (
          <button key={c.id} type="button" className={`chambre-carte ${String(c.id) === String(chambreId) ? 'choisie' : ''}`} onClick={() => onChoisir(c.id)}>
            <strong>{c.numero}</strong>
            <small className="muet">Étage {c.etage}</small>
            <span className="chambre-prix">{mad(type.prix_nuit_ttc)}<small> / nuit</small></span>
            {nuits > 0 && <small className="muet">{nuits} nuit{nuits > 1 ? 's' : ''} : {mad(total(type))}</small>}
          </button>
        ))}
      </div>
    </div>
  )
}

function NouvelleReservation({ debut, chambreId, onFermer, onCree }) {
  const [d, setD] = useState({ date_arrivee: debut, date_depart: ajouterJours(debut, 2), adultes: 2, enfants: 0, petit_dejeuner: true, dejeuner: false, chambre_id: chambreId })
  const [nouveauClient, setNouveauClient] = useState(null)
  const { donnees: libres } = useApi('/reception/disponibles', { params: { du: d.date_arrivee, au: d.date_depart } })
  const { donnees: clients, recharger: rechargerClients } = useApi('/clients', { params: { per_page: 500 } })
  const { donnees: parametres } = useApi('/parametres')
  const { donnees: types } = useApi('/types-chambre', { params: { per_page: 100 } })
  const { occupe, erreur, executer } = useAction()
  const maj = (k) => (e) => setD({ ...d, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })
  const param = (cle) => Number(parametres?.data?.find((p) => p.cle === cle)?.valeur ?? 0)

  const creer = () =>
    executer(async (api) => {
      let clientId = d.client_id
      if (nouveauClient) {
        clientId = (await api.post('/clients', nouveauClient)).data.id
        rechargerClients()
      }
      return api.post('/reservations', { ...d, client_id: clientId })
    }).then((r) => { onCree(r.data.id); onFermer() }).catch(() => {})

  const chambre = libres?.data?.find((c) => String(c.id) === String(d.chambre_id))
  const nuits = Math.max(0, (new Date(d.date_depart) - new Date(d.date_arrivee)) / 86400000)
  const personnes = Number(d.adultes || 0) + Number(d.enfants || 0)
  const repas = (d.petit_dejeuner ? param('prix_petit_dejeuner') : 0) + (d.dejeuner ? param('prix_dejeuner') : 0)
  const total = chambre ? nuits * Number(chambre.type.prix_nuit_ttc) + personnes * nuits * repas : 0

  return (
    <Fenetre titre="Nouvelle réservation" large onFermer={onFermer}
      pied={<>{chambre && <span className="gras">Estimation : {mad(total)} TTC</span>}
        <span className="espace" /><button className="btn" onClick={onFermer}>Annuler</button>
        <button className="btn btn-primaire" disabled={occupe} onClick={creer}>Réserver</button></>}>
      <Erreur erreur={erreur} />
      <div className="formulaire-2">
        <Champ label="Arrivée"><input type="date" value={d.date_arrivee} onChange={maj('date_arrivee')} /></Champ>
        <Champ label="Départ"><input type="date" value={d.date_depart} onChange={maj('date_depart')} /></Champ>
        <Champ label="Adultes"><input type="number" min="1" value={d.adultes} onChange={maj('adultes')} /></Champ>
        <Champ label="Enfants"><input type="number" min="0" value={d.enfants} onChange={maj('enfants')} /></Champ>
      </div>
      <ChoixChambre key={`${d.date_arrivee}-${d.date_depart}`} libres={libres?.data} types={types?.data} chambreId={d.chambre_id}
        personnes={personnes} nuits={nuits} repasParNuit={repas} onChoisir={(id) => setD({ ...d, chambre_id: id })} />
      <div className="formulaire">
        <label className="ligne"><input type="checkbox" style={{ width: 'auto' }} checked={d.petit_dejeuner} onChange={maj('petit_dejeuner')} /> Option petit-déjeuner ({mad(param('prix_petit_dejeuner'))} par personne et par jour)</label>
        <label className="ligne"><input type="checkbox" style={{ width: 'auto' }} checked={d.dejeuner} onChange={maj('dejeuner')} /> Option déjeuner ({mad(param('prix_dejeuner'))} par personne et par jour)</label>
      </div>
      {/* Le bouton qui bascule entre client existant et nouveau client reste au même endroit */}
      <div className="ligne">
        <Champ label="Client">
          {nouveauClient ? (
            <input readOnly value="Nouveau client : à saisir ci-dessous" style={{ minWidth: 320, background: 'var(--accent-clair)' }} />
          ) : (
            <select value={d.client_id ?? ''} onChange={maj('client_id')} style={{ minWidth: 320 }}>
              <option value="">—</option>
              {(clients?.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.nom} {c.prenom} ({c.nationalite})</option>)}
            </select>
          )}
        </Champ>
        {nouveauClient
          ? <button className="btn" style={{ alignSelf: 'flex-end' }} onClick={() => setNouveauClient(null)}>Choisir un client existant</button>
          : <button className="btn" style={{ alignSelf: 'flex-end' }} onClick={() => setNouveauClient({})}>+ Nouveau client</button>}
      </div>
      {nouveauClient && (
        <div className="formulaire-2">
          {[['nom', 'Nom'], ['prenom', 'Prénom'], ['telephone', 'Téléphone'], ['email', 'Email'], ['nationalite', 'Nationalité'], ['piece_identite', "Pièce d'identité"]].map(([k, l]) => (
            <Champ key={k} label={l}><input value={nouveauClient[k] ?? ''} onChange={(e) => setNouveauClient({ ...nouveauClient, [k]: e.target.value })} /></Champ>
          ))}
        </div>
      )}
    </Fenetre>
  )
}

const PAS_PRETE = ['A_NETTOYER', 'EN_NETTOYAGE', 'A_CONTROLER']

// Planning des chambres : une ligne par chambre, une colonne par jour, les séjours en barres.
export default function Reception() {
  const { peut } = useAuth()
  const [du, setDu] = useState(ajouterJours(isoJour(), -2))
  const [ouverte, setOuverte] = useState(null)
  const [nouvelle, setNouvelle] = useState(null)
  const { donnees: p, recharger } = useApi('/reception/planning', { params: { du, jours: JOURS }, intervalle: 20000 })
  const jours = Array.from({ length: JOURS }, (_, i) => ajouterJours(du, i))
  const aujourdhui = isoJour()
  const rec = peut('REC')

  const ecart = (iso) => Math.round((new Date(`${iso.slice(0, 10)}T12:00:00Z`) - new Date(`${du}T12:00:00Z`)) / 86400000)
  const borne = (n) => Math.min(JOURS, Math.max(0, n))
  const barre = (r) => ({ gridColumn: `${borne(ecart(r.date_arrivee)) + 2} / ${borne(ecart(r.date_depart)) + 2}` })
  const numero = (r) => p.chambres.find((c) => c.id === r.chambre_id)?.numero
  const arrivees = p?.reservations.filter((r) => r.statut === 'CONFIRMEE' && r.date_arrivee.slice(0, 10) === aujourdhui) ?? []
  const departs = p?.reservations.filter((r) => r.statut === 'EN_COURS' && r.date_depart.slice(0, 10) <= aujourdhui) ?? []

  return (
    <Page titre="Réception" sousTitre="Planning des chambres, arrivées et départs"
      actions={<>
        <button className="btn" onClick={() => setDu(ajouterJours(du, -7))}>←</button>
        <button className="btn" onClick={() => setDu(ajouterJours(isoJour(), -2))}>Aujourd'hui</button>
        <button className="btn" onClick={() => setDu(ajouterJours(du, 7))}>→</button>
        {rec && <button className="btn btn-primaire" onClick={() => setNouvelle({ jour: aujourdhui })}>+ Réservation</button>}
      </>}>
      {p && (
        <div className="indicateurs">
          <div className="indicateur carte"><span className="muet">Arrivées du jour</span><strong>{arrivees.length}</strong>
            <small className="muet">{arrivees.map((r) => `${r.client.nom} (${numero(r)})`).join(', ') || '—'}</small></div>
          <div className="indicateur carte"><span className="muet">Départs à traiter</span><strong>{departs.length}</strong>
            <small className="muet">{departs.map((r) => `${r.client.nom} (${numero(r)})`).join(', ') || '—'}</small></div>
          <div className="indicateur carte"><span className="muet">Chambres prêtes</span><strong>{p.chambres.filter((c) => c.etat === 'DISPONIBLE').length}</strong>
            <small className="muet">sur {p.chambres.length} · {p.chambres.filter((c) => PAS_PRETE.includes(c.etat)).length} au ménage</small></div>
        </div>
      )}
      <div className="ligne">
        <span className="legende"><i style={{ background: 'var(--info)' }} /> Confirmée</span>
        <span className="legende"><i style={{ background: 'var(--ok)' }} /> Client présent</span>
        <span className="legende"><i style={{ background: '#a3acb9' }} /> Terminée</span>
        <span className="legende"><span className="point point-sale" /> Chambre au ménage</span>
        <span className="legende"><span className="point point-hs" /> Hors service</span>
        <span className="legende">☕ Option repas</span>
      </div>
      {p && (
        <div className="carte defilement">
          <div className="planning" style={{ gridTemplateColumns: `130px repeat(${JOURS}, minmax(56px, 1fr))` }}>
            <div className="planning-entete">Chambre</div>
            {jours.map((j) => (
              <div key={j} className={`planning-entete ${j === aujourdhui ? 'aujourdhui' : ''}`}>
                {new Date(`${j}T12:00:00Z`).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })}
              </div>
            ))}
            {p.chambres.map((c) => (
              <div key={c.id} className="planning-ligne" style={{ gridColumn: '1 / -1', gridTemplateColumns: 'subgrid' }}>
                <div className="planning-chambre" title={c.etat}>
                  <strong>{c.numero}</strong> <small>{c.type.code}</small>
                  {PAS_PRETE.includes(c.etat) && <span className="point point-sale" />}
                  {c.etat === 'HORS_SERVICE' && <span className="point point-hs" />}
                </div>
                {jours.map((j, i) => (
                  <button key={j} className={`planning-case ${j === aujourdhui ? 'aujourdhui' : ''}`} style={{ gridColumn: i + 2 }}
                    onClick={() => rec && setNouvelle({ jour: j, chambre: c.id })} title={rec ? 'Nouvelle réservation' : undefined} />
                ))}
                {p.reservations.filter((r) => r.chambre_id === c.id).map((r) => (
                  <button key={r.id} className={`sejour sejour-${r.statut}`} style={barre(r)} onClick={() => setOuverte(r.id)}>
                    {r.client.nom} {r.client.prenom?.[0]}.{r.petit_dejeuner || r.dejeuner ? ' ☕' : ''}
                  </button>
                ))}
              </div>
            ))}
          </div>
        </div>
      )}
      {ouverte && <FenetreReservation id={ouverte} onFermer={() => setOuverte(null)} onChange={recharger} />}
      {nouvelle && <NouvelleReservation debut={nouvelle.jour} chambreId={nouvelle.chambre} onFermer={() => setNouvelle(null)} onCree={(id) => { recharger(); setOuverte(id) }} />}
    </Page>
  )
}
