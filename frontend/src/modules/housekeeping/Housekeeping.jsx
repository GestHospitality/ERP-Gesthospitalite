import { useState } from 'react'
import { useAuth } from '../../auth/AuthContext'
import { Champ, Erreur, Fenetre, Page, Statut } from '../../ui/composants'
import { heure, nombre } from '../../ui/format'
import { useAction, useApi } from '../../ui/useApi'

// Contrôle d'une chambre : conforme (produits sortis du stock, chambre Disponible) ou à reprendre.
function FenetreControle({ id, onFermer, onFait }) {
  const { donnees: t } = useApi(`/taches-menage/${id}`)
  const { occupe, erreur, setErreur, executer } = useAction()
  const [quantites, setQuantites] = useState(null)
  const [remarque, setRemarque] = useState('')
  if (!t) return null
  const q = quantites ?? Object.fromEntries(t.kit.map((k) => [k.produit_id, Number(k.quantite)]))

  const controler = (conforme) =>
    executer((api) => api.post(`/taches-menage/${id}/controler`, conforme
      ? { conforme: true, produits: Object.fromEntries(Object.entries(q).filter(([, v]) => Number(v) > 0)) }
      : { conforme: false, remarque })).then(() => { onFait(); onFermer() }).catch(() => {})

  return (
    <Fenetre titre={`Contrôle de la chambre ${t.chambre.numero}`} large onFermer={onFermer}
      pied={<>
        <button className="btn btn-danger" disabled={occupe} onClick={() => controler(false)}>Non conforme : à reprendre</button>
        <span className="espace" />
        <button className="btn btn-primaire" disabled={occupe} onClick={() => controler(true)}>Conforme : chambre Disponible</button>
      </>}>
      <Erreur erreur={erreur} onFermer={() => setErreur(null)} />
      <p className="muet">Ménage fait par <strong>{t.agent?.prenom} {t.agent?.nom}</strong> · {t.chambre.type.libelle} · tâche {t.numero}{t.nb_refus ? ` · déjà refusée ${t.nb_refus} fois` : ''}</p>
      <h3>Produits utilisés (sortis du stock si conforme)</h3>
      <table className="tableau">
        <thead><tr><th>Produit</th><th className="nombre">En stock</th><th className="nombre">Quantité utilisée</th></tr></thead>
        <tbody>
          {t.kit.map((k) => (
            <tr key={k.produit_id}>
              <td>{k.libelle}</td>
              <td className="nombre">{nombre(k.disponible)} {k.unite}</td>
              <td className="nombre">
                <input type="number" step="any" min="0" style={{ width: 100 }} value={q[k.produit_id]}
                  onChange={(e) => setQuantites({ ...q, [k.produit_id]: e.target.value })} /> {k.unite}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      <Champ label="Remarque (obligatoire si non conforme)"><input value={remarque} onChange={(e) => setRemarque(e.target.value)} placeholder="Ex. salle de bain à reprendre" /></Champ>
    </Fenetre>
  )
}

function Carte({ t, agents, hsk, onAgir, onControler }) {
  const [agent, setAgent] = useState('')
  return (
    <div className={`carte carte-corps tache ${t.arrivee_attendue ? 'tache-prioritaire' : ''}`}>
      <div className="ligne">
        <strong style={{ fontSize: '1.3rem' }}>{t.chambre.numero}</strong>
        <span className="muet">{t.chambre.type.libelle}</span>
        <span className="espace" />
        {t.arrivee_attendue && <span className="badge badge-danger">Client attendu</span>}
      </div>
      <small className="muet">{t.motif} · {t.numero}{t.attribuee_le ? ` · depuis ${heure(t.attribuee_le)}` : ''}</small>
      {t.agent && <div>👤 {t.agent.prenom} {t.agent.nom}</div>}
      {t.nb_refus > 0 && <div className="badge badge-attention">Refusée {t.nb_refus}× : {t.remarque}</div>}
      {hsk && t.statut === 'A_ATTRIBUER' && (
        <div className="ligne">
          <select value={agent} onChange={(e) => setAgent(e.target.value)}>
            <option value="">Choisir un agent…</option>
            {agents.map((a) => <option key={a.id} value={a.id}>{a.prenom} {a.nom} ({a.en_cours} en cours)</option>)}
          </select>
          <button className="btn btn-primaire" disabled={!agent} onClick={() => onAgir(t.id, 'attribuer', { agent_id: agent })}>Attribuer</button>
        </div>
      )}
      {hsk && t.statut === 'ATTRIBUEE' && <button className="btn" onClick={() => onAgir(t.id, 'terminer')}>L'agent a terminé</button>}
      {hsk && t.statut === 'A_CONTROLER' && <button className="btn btn-primaire" onClick={() => onControler(t.id)}>Contrôler</button>}
    </div>
  )
}

const COLONNES = [['A_ATTRIBUER', 'À nettoyer (à attribuer)'], ['ATTRIBUEE', 'En nettoyage'], ['A_CONTROLER', 'À contrôler']]

// Tableau de la gouvernante générale : une colonne par étape, les chambres attendues aujourd'hui en premier.
export default function Housekeeping() {
  const { peut } = useAuth()
  const hsk = peut('HSK')
  const { donnees: d, recharger } = useApi('/housekeeping/tableau', { intervalle: 15000 })
  const { donnees: agents, recharger: rechargerAgents } = useApi('/agents-menage', { params: { actifs: 1 } })
  const { donnees: chambres } = useApi(hsk ? '/chambres' : null, { params: { etat: 'DISPONIBLE' } })
  const { occupe, erreur, setErreur, executer } = useAction()
  const [controle, setControle] = useState(null)
  const [nouvelle, setNouvelle] = useState(false)
  const [manuelle, setManuelle] = useState({ motif: 'Remise en état' })

  const maj = () => { recharger(); rechargerAgents() }
  const agir = (id, action, corps) => executer((api) => api.post(`/taches-menage/${id}/${action}`, corps)).then(maj).catch(() => {})
  const creer = () => executer((api) => api.post('/taches-menage', manuelle)).then(() => { setNouvelle(false); maj() }).catch(() => {})
  const tri = (a, b) => Number(b.arrivee_attendue) - Number(a.arrivee_attendue)

  return (
    <Page titre="Gouvernante générale" sousTitre="Chambres à nettoyer, attribution aux agents et contrôle avant remise « Disponible »"
      actions={hsk && <button className="btn" onClick={() => setNouvelle(true)}>+ Tâche manuelle</button>}>
      <Erreur erreur={erreur} onFermer={() => setErreur(null)} />
      {d && (
        <div className="ligne">
          {Object.entries(d.etats).map(([etat, n]) => <span key={etat} className="ligne"><Statut valeur={etat} /> <strong>{n}</strong></span>)}
        </div>
      )}
      <div className="kanban" style={{ opacity: occupe ? 0.6 : 1 }}>
        {COLONNES.map(([statut, titre]) => {
          const taches = d?.taches.filter((t) => t.statut === statut).sort(tri) ?? []
          return (
            <div key={statut} className="kanban-colonne">
              <h3>{titre} <span className="badge">{taches.length}</span></h3>
              {taches.length === 0 && <p className="muet">Rien ici.</p>}
              {taches.map((t) => <Carte key={t.id} t={t} hsk={hsk} agents={agents?.data ?? []} onAgir={agir} onControler={setControle} />)}
            </div>
          )
        })}
        <div className="kanban-colonne">
          <h3>Remises « Disponible » aujourd'hui <span className="badge badge-ok">{d?.controlees_aujourdhui.length ?? 0}</span></h3>
          {d?.controlees_aujourdhui.map((t) => (
            <div key={t.id} className="carte carte-corps tache">
              <div className="ligne"><strong>{t.chambre.numero}</strong><span className="espace" /><small className="muet">{heure(t.controlee_le)}</small></div>
              <small className="muet">{t.agent?.prenom} {t.agent?.nom}</small>
            </div>
          ))}
        </div>
      </div>
      {controle && <FenetreControle id={controle} onFermer={() => setControle(null)} onFait={maj} />}
      {nouvelle && (
        <Fenetre titre="Nouvelle tâche de ménage" onFermer={() => setNouvelle(false)}
          pied={<><span className="espace" /><button className="btn btn-primaire" disabled={occupe} onClick={creer}>Créer</button></>}>
          <Erreur erreur={erreur} />
          <Champ label="Chambre (disponible)">
            <select value={manuelle.chambre_id ?? ''} onChange={(e) => setManuelle({ ...manuelle, chambre_id: e.target.value })}>
              <option value="">—</option>
              {(chambres?.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.numero} · {c.type.libelle}</option>)}
            </select>
          </Champ>
          <Champ label="Motif"><input value={manuelle.motif} onChange={(e) => setManuelle({ ...manuelle, motif: e.target.value })} /></Champ>
        </Fenetre>
      )}
    </Page>
  )
}
