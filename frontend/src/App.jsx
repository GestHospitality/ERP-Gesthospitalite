import { useEffect, useState } from 'react'
import { useAuth } from './auth/AuthContext'
import Connexion from './auth/Connexion'
import { Squelette } from './ui/composants'
import { ROUTES } from './routes'

// Petit routeur par ancre (#/salle, #/cuisine…) : pas de dépendance supplémentaire.
function useRoute() {
  const lire = () => window.location.hash.replace(/^#\/?/, '') || ''
  const [route, setRoute] = useState(lire)
  useEffect(() => {
    const maj = () => setRoute(lire())
    window.addEventListener('hashchange', maj)
    return () => window.removeEventListener('hashchange', maj)
  }, [])
  return route
}

export default function App() {
  const { utilisateur, pret, deconnexion, peut } = useAuth()
  const route = useRoute()

  if (!pret) return <Squelette />
  if (!utilisateur) return <Connexion />

  const permises = ROUTES.filter((r) => peut(...r.roles))
  const active = permises.find((r) => r.chemin === route) ?? permises[0]
  const Ecran = active?.ecran
  const sections = [...new Set(permises.map((r) => r.section))]

  return (
    <div className="erp">
      <aside className="menu">
        <div className="marque">
          <div className="logo">GH</div>
          <div>
            Guest Hospitality
            <small>ERP hôtelier</small>
          </div>
        </div>
        <nav>
          {sections.map((s) => (
            <div key={s} className="menu-section">
              <span className="menu-titre">{s}</span>
              {permises.filter((r) => r.section === s).map((r) => (
                <a key={r.chemin} href={`#/${r.chemin}`} className={r === active ? 'actif' : ''}>
                  <span className="menu-icone">{r.icone}</span> {r.titre}
                </a>
              ))}
            </div>
          ))}
        </nav>
        <div className="menu-utilisateur">
          <div>
            <strong>{utilisateur.name}</strong>
            <small>{utilisateur.role_libelle}</small>
          </div>
          <button className="btn-lien" onClick={deconnexion}>Déconnexion</button>
        </div>
      </aside>
      <main className="contenu">{Ecran ? <Ecran key={active.chemin} /> : <p className="vide">Aucun écran pour ce rôle.</p>}</main>
    </div>
  )
}
