import { useCallback, useEffect, useState } from 'react'
import api from '../api/client'

// Charge une ressource GET et la recharge à la demande (ou toutes les `intervalle` ms).
export function useApi(url, { params, intervalle } = {}) {
  const [donnees, setDonnees] = useState(null)
  const [erreur, setErreur] = useState(null)
  const [chargement, setChargement] = useState(true)
  const cle = JSON.stringify(params ?? {})

  const recharger = useCallback(() => {
    if (!url) return Promise.resolve()
    return api
      .get(url, { params: JSON.parse(cle) })
      .then((r) => {
        setDonnees(r.data)
        setErreur(null)
      })
      .catch(setErreur)
      .finally(() => setChargement(false))
  }, [url, cle])

  useEffect(() => {
    recharger()
    if (!intervalle) return undefined
    const id = setInterval(recharger, intervalle)
    return () => clearInterval(id)
  }, [recharger, intervalle])

  return { donnees, erreur, chargement, recharger, setDonnees }
}

// Exécute une action (POST/PUT/DELETE) en gérant l'état « occupé » et l'erreur.
export function useAction() {
  const [occupe, setOccupe] = useState(false)
  const [erreur, setErreur] = useState(null)

  const executer = useCallback(async (fn) => {
    setOccupe(true)
    setErreur(null)
    try {
      return await fn(api)
    } catch (e) {
      setErreur(e)
      throw e
    } finally {
      setOccupe(false)
    }
  }, [])

  return { occupe, erreur, setErreur, executer }
}
