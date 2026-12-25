// Mise en forme commune : montants en MAD, quantités, dates en heure du Maroc.
const FUSEAU = 'Africa/Casablanca'

export const mad = (v) =>
  v === null || v === undefined || v === ''
    ? '–'
    : `${Number(v).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MAD`

export const nombre = (v, max = 3) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('fr-FR', { maximumFractionDigits: max }))

export const date = (v) => (v ? new Date(v.length === 10 ? `${v}T12:00:00Z` : v).toLocaleDateString('fr-FR', { timeZone: FUSEAU }) : '–')

export const dateHeure = (v) =>
  v ? new Date(v).toLocaleString('fr-FR', { timeZone: FUSEAU, dateStyle: 'short', timeStyle: 'short' }) : '–'

export const heure = (v) => (v ? new Date(v).toLocaleTimeString('fr-FR', { timeZone: FUSEAU, hour: '2-digit', minute: '2-digit' }) : '–')

export const isoJour = (d = new Date()) => {
  const z = new Date(d.getTime() - d.getTimezoneOffset() * 60000)
  return z.toISOString().slice(0, 10)
}

export const ajouterJours = (iso, n) => {
  const d = new Date(`${iso}T12:00:00Z`)
  d.setUTCDate(d.getUTCDate() + n)
  return d.toISOString().slice(0, 10)
}
