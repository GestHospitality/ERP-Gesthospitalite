import axios from 'axios'

// Client HTTP unique pour tous les modules.
// En local, Vite redirige /api vers Laravel ; en ligne, VITE_API_URL donne l'adresse de l'API.
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
})

export const CLE_JETON = 'ghr.jeton'

// Jeton Sanctum de l'utilisateur connecté.
api.interceptors.request.use((config) => {
  const jeton = localStorage.getItem(CLE_JETON)
  if (jeton) config.headers.Authorization = `Bearer ${jeton}`
  return config
})

// Toute erreur arrive au format commun { code, message, details }.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const data = error.response?.data
    if (error.response?.status === 401 && !error.config.url.includes('/auth/login')) {
      localStorage.removeItem(CLE_JETON)
      window.dispatchEvent(new Event('ghr:deconnexion'))
    }
    return Promise.reject({
      status: error.response?.status ?? 0,
      code: data?.code ?? 'NETWORK_ERROR',
      message: data?.message ?? "Impossible de joindre l'API.",
      details: data?.details ?? {},
    })
  },
)

export default api
