import { useState } from 'react'
import { Erreur } from '../ui/composants'
import { useAuth } from './AuthContext'

// Les sections de l'hôtel : on choisit d'abord la sienne, puis on se connecte.
// Pour la démo, chaque section accepte Admin / Admin-123 (DemoSeeder) : la section choisie décide du compte.
const SECTIONS = [
  { role: 'REC', icone: '🛎️', titre: 'Réceptionniste', desc: 'Clients, réservations, arrivées et départs' },
  { role: 'HSK', icone: '🧹', titre: 'Gouvernante générale', desc: 'Chambres à nettoyer, agents, contrôle' },
  { role: 'CAI', icone: '💳', titre: 'Caissier', desc: 'Factures et paiements' },
  { role: 'MAG', icone: '📦', titre: 'Magasinier', desc: 'Stocks, fournisseurs, commandes' },
  { role: 'DIR', icone: '📊', titre: 'Directeur', desc: 'Statistiques et supervision' },
  { role: 'ADM', icone: '🔑', titre: 'Administrateur', desc: 'Utilisateurs, tarifs, paramètres' },
]

function Formulaire({ section, onRetour }) {
  const { connexion } = useAuth()
  const [identifiant, setIdentifiant] = useState('')
  const [motDePasse, setMotDePasse] = useState('')
  const [erreur, setErreur] = useState(null)
  const [occupe, setOccupe] = useState(false)

  const valider = (e) => {
    e.preventDefault()
    setOccupe(true)
    setErreur(null)
    connexion(identifiant, motDePasse, section.role).catch(setErreur).finally(() => setOccupe(false))
  }

  return (
    <div className="etape">
      <button className="btn-lien" onClick={onRetour} style={{ alignSelf: 'flex-start' }}>← Changer de section</button>
      <div className="section-choisie">
        <span className="section-icone">{section.icone}</span>
        <div>
          <h2>{section.titre}</h2>
          <small className="muet">{section.desc}</small>
        </div>
      </div>
      <form onSubmit={valider} className="formulaire">
        <Erreur erreur={erreur} />
        <label className="champ"><span>Nom d'utilisateur</span>
          <input autoComplete="username" autoFocus value={identifiant} onChange={(e) => setIdentifiant(e.target.value)} required />
        </label>
        <label className="champ"><span>Mot de passe</span>
          <input type="password" autoComplete="current-password" value={motDePasse} onChange={(e) => setMotDePasse(e.target.value)} required />
        </label>
        <button className="btn btn-primaire" disabled={occupe}>Se connecter</button>
      </form>
      <p className="muet demo-indice">
        Démonstration : Admin / Admin-123{' '}
        <button className="btn-lien" onClick={() => { setIdentifiant('Admin'); setMotDePasse('Admin-123') }}>Remplir</button>
      </p>
    </div>
  )
}

export default function Connexion() {
  const [section, setSection] = useState(null)

  return (
    <div className="connexion">
      <div className="connexion-marque">
        <div className="logo">GH</div>
        <h1>Guest <span>Hospitality</span></h1>
        <p>L'ERP de l'hôtel : réservations, ménage, stocks, facturation.</p>
      </div>
      <div className="connexion-panneau carte">
        {section ? (
          <Formulaire key={section.role} section={section} onRetour={() => setSection(null)} />
        ) : (
          <div className="etape">
            <h2>Choisissez votre section</h2>
            <p className="muet">Chaque employé se connecte à l'espace de son poste.</p>
            <div className="sections">
              {SECTIONS.map((s) => (
                <button key={s.role} className="section-carte" onClick={() => setSection(s)}>
                  <span className="section-icone">{s.icone}</span>
                  <strong>{s.titre}</strong>
                  <small>{s.desc}</small>
                </button>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
