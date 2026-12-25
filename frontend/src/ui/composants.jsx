import { useEffect, useLayoutEffect, useRef, useState } from 'react'

export function Page({ titre, sousTitre, actions, children }) {
  return (
    <section className="page">
      <header className="page-entete">
        <div>
          <h1>{titre}</h1>
          {sousTitre && <p className="muet">{sousTitre}</p>}
        </div>
        <div className="ligne">{actions}</div>
      </header>
      {children}
    </section>
  )
}

export function Erreur({ erreur, onFermer }) {
  if (!erreur) return null
  const details = erreur.details && typeof erreur.details === 'object' ? erreur.details : {}
  const champs = erreur.code === 'VALIDATION_ERROR' ? Object.values(details).flat() : []
  return (
    <div className="alerte alerte-danger" role="alert">
      <div>
        <strong>{erreur.message}</strong>
        {erreur.code?.startsWith('RG-') && <span className="badge badge-danger" style={{ marginLeft: 8 }}>{erreur.code}</span>}
        {details.libelle && details.manquant && <div>Il manque {details.manquant} de « {details.libelle} ».</div>}
        {champs.map((m) => <div key={m}>{m}</div>)}
      </div>
      {onFermer && <button onClick={onFermer} aria-label="Fermer">×</button>}
    </div>
  )
}

export function Fenetre({ titre, onFermer, children, pied, large }) {
  useEffect(() => {
    const touche = (e) => e.key === 'Escape' && onFermer()
    window.addEventListener('keydown', touche)
    return () => window.removeEventListener('keydown', touche)
  }, [onFermer])

  return (
    <div className="voile" onMouseDown={(e) => e.target === e.currentTarget && onFermer()}>
      <div className={`fenetre carte ${large ? 'fenetre-large' : ''}`} role="dialog" aria-label={titre}>
        <header className="fenetre-entete">
          <h2>{titre}</h2>
          <button className="btn-lien" onClick={onFermer} aria-label="Fermer">✕</button>
        </header>
        <div className="fenetre-corps">{children}</div>
        {pied && <footer className="fenetre-pied">{pied}</footer>}
      </div>
    </div>
  )
}

export function Champ({ label, children, aide }) {
  return (
    <label className="champ">
      <span>{label}</span>
      {children}
      {aide && <small className="muet">{aide}</small>}
    </label>
  )
}

// Compteur animé : la partie numérique d'une valeur (« 4 455,15 MAD », « 63,2 % », 12) monte de 0 à sa valeur.
const NOMBRE = /-?\d[\d\s\u202f\u00a0]*(,\d+)?/

function useCompteur(valeur) {
  const texte = String(valeur ?? '')
  const m = texte.match(NOMBRE)
  const cible = m ? Number(m[0].replace(/[\s\u202f\u00a0]/g, '').replace(',', '.')) : null
  const decimales = m?.[1] ? m[1].length - 1 : 0
  const [courant, setCourant] = useState(cible === null ? null : 0)
  const precedent = useRef(0)

  useEffect(() => {
    if (cible === null || Number.isNaN(cible)) return undefined
    const depart = precedent.current
    precedent.current = cible
    const duree = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 1 : 900
    let image
    const debut = performance.now()
    const pas = (t) => {
      const k = Math.min(1, (t - debut) / duree)
      setCourant(depart + (cible - depart) * (1 - (1 - k) ** 3))
      if (k < 1) image = requestAnimationFrame(pas)
    }
    image = requestAnimationFrame(pas)
    return () => cancelAnimationFrame(image)
  }, [cible])

  if (cible === null || Number.isNaN(cible) || courant === null) return texte
  const formate = courant.toLocaleString('fr-FR', { minimumFractionDigits: decimales, maximumFractionDigits: decimales })
  return texte.replace(m[0], formate)
}

export function Indicateur({ titre, valeur, detail, ton }) {
  const affiche = useCompteur(valeur)
  return (
    <div className={`indicateur carte ${ton ? `indicateur-${ton}` : ''}`}>
      <span className="muet">{titre}</span>
      <strong>{affiche}</strong>
      {detail && <small className="muet">{detail}</small>}
    </div>
  )
}

export function Squelette({ lignes = 4 }) {
  return <div className="squelette" aria-label="Chargement">{Array.from({ length: lignes }, (_, i) => <span key={i} />)}</div>
}

export function Onglets({ onglets, actif, onChange }) {
  const nav = useRef(null)
  const [curseur, setCurseur] = useState({ left: 0, width: 0 })
  useLayoutEffect(() => {
    const bouton = nav.current?.querySelector('button.actif')
    if (bouton) setCurseur({ left: bouton.offsetLeft, width: bouton.offsetWidth })
  }, [actif, onglets.length])

  return (
    <nav className="onglets" ref={nav}>
      {onglets.map(([cle, libelle]) => (
        <button key={cle} className={cle === actif ? 'actif' : ''} onClick={() => onChange(cle)}>
          {libelle}
        </button>
      ))}
      <span className="onglets-curseur" style={curseur} />
    </nav>
  )
}

const TONS = {
  CONFIRMEE: 'info', EN_COURS: 'ok', TERMINEE: '', ANNULEE: 'danger',
  DISPONIBLE: 'ok', OCCUPEE: 'info', A_NETTOYER: 'attention', EN_NETTOYAGE: 'accent', A_CONTROLER: 'attention', HORS_SERVICE: 'danger',
  A_ATTRIBUER: 'attention', ATTRIBUEE: 'accent', CONTROLEE: 'ok',
  A_PAYER: 'attention', PAYEE: 'ok', BROUILLON: 'attention', ENVOYEE: 'info', RECUE: 'ok',
}
const LIBELLES = {
  CONFIRMEE: 'Confirmée', EN_COURS: 'Séjour en cours', TERMINEE: 'Terminée', ANNULEE: 'Annulée',
  DISPONIBLE: 'Disponible', OCCUPEE: 'Occupée', A_NETTOYER: 'À nettoyer', EN_NETTOYAGE: 'En nettoyage', A_CONTROLER: 'À contrôler', HORS_SERVICE: 'Hors service',
  A_ATTRIBUER: 'À attribuer', ATTRIBUEE: 'Attribuée', CONTROLEE: 'Contrôlée',
  A_PAYER: 'À payer', PAYEE: 'Payée', BROUILLON: 'Brouillon', ENVOYEE: 'Envoyée', RECUE: 'Reçue',
}

export function Statut({ valeur }) {
  return <span className={`badge ${TONS[valeur] ? `badge-${TONS[valeur]}` : ''}`}>{LIBELLES[valeur] ?? valeur}</span>
}

export function Tableau({ colonnes, lignes, onClic, vide = 'Aucune donnée.' }) {
  if (!lignes) return <Squelette />
  if (lignes.length === 0) return <p className="vide">{vide}</p>
  return (
    <div className="defilement">
      <table className="tableau">
        <thead>
          <tr>
            {colonnes.map((c) => (
              <th key={c.titre} className={c.nombre ? 'nombre' : ''}>{c.titre}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {lignes.map((l, i) => (
            <tr key={l.id ?? i} className={onClic ? 'cliquable' : ''} onClick={onClic ? () => onClic(l) : undefined}>
              {colonnes.map((c) => (
                <td key={c.titre} className={c.nombre ? 'nombre' : ''}>{c.rendu ? c.rendu(l) : l[c.cle]}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
