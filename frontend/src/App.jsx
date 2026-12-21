import { useEffect, useState } from 'react'
import api from './api/client'

function App() {
  const [etat, setEtat] = useState('chargement...')

  useEffect(() => {
    api
      .get('/health')
      .then((res) => setEtat(res.data.db === 'ok' ? 'API et base de données OK' : 'Réponse inattendue'))
      .catch((err) => setEtat(`Erreur ${err.code} : ${err.message}`))
  }, [])

  return (
    <main style={{ fontFamily: 'sans-serif', padding: '2rem' }}>
      <h1>GestHospitalité – Restauration</h1>
      <p>État du système : <strong>{etat}</strong></p>
    </main>
  )
}

export default App
