import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import api, { CLE_JETON } from '../api/client'

const Ctx = createContext(null)

export function AuthProvider({ children }) {
  const [utilisateur, setUtilisateur] = useState(null)
  const [pret, setPret] = useState(() => !localStorage.getItem(CLE_JETON))

  useEffect(() => {
    const deconnecte = () => setUtilisateur(null)
    window.addEventListener('ghr:deconnexion', deconnecte)
    if (localStorage.getItem(CLE_JETON)) {
      api.get('/auth/moi').then((r) => setUtilisateur(r.data)).catch(() => {}).finally(() => setPret(true))
    }
    return () => window.removeEventListener('ghr:deconnexion', deconnecte)
  }, [])

  const connexion = useCallback(async (identifiant, password, role) => {
    const r = await api.post('/auth/login', { identifiant, password, role })
    localStorage.setItem(CLE_JETON, r.data.token)
    setUtilisateur(r.data.user)
  }, [])

  const deconnexion = useCallback(() => {
    api.post('/auth/logout').catch(() => {})
    localStorage.removeItem(CLE_JETON)
    setUtilisateur(null)
  }, [])

  const peut = useCallback((...roles) => !!utilisateur && (utilisateur.role === 'ADM' || roles.includes(utilisateur.role)), [utilisateur])

  return <Ctx.Provider value={{ utilisateur, pret, connexion, deconnexion, peut }}>{children}</Ctx.Provider>
}

// eslint-disable-next-line react-refresh/only-export-components
export const useAuth = () => useContext(Ctx)
