import axios from 'axios'

// Client HTTP unique pour tous les modules.
// En local, Vite redirige /api vers Laravel ; en ligne, VITE_API_URL donne l'adresse de l'API.
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
})

// Toute erreur arrive au format commun { code, message, details }.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const data = error.response?.data
    return Promise.reject({
      status: error.response?.status ?? 0,
      code: data?.code ?? 'NETWORK_ERROR',
      message: data?.message ?? "Impossible de joindre l'API.",
      details: data?.details ?? {},
    })
  },
)

export default api
