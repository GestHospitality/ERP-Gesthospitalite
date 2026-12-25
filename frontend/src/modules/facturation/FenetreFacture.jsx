import { useState } from 'react'
import { useAuth } from '../../auth/AuthContext'
import { Erreur, Fenetre, Statut } from '../../ui/composants'
import { dateHeure, mad, nombre } from '../../ui/format'
import { useAction, useApi } from '../../ui/useApi'
import { MODES, libelleMode } from './modes'


// Détail d'une facture de séjour, impression et encaissement par le caissier.
export default function FenetreFacture({ factureId, onFermer, onPayee }) {
  const { peut } = useAuth()
  const { donnees: f, recharger } = useApi(`/factures/${factureId}`)
  const { occupe, erreur, setErreur, executer } = useAction()
  const [montant, setMontant] = useState('')
  const [reference, setReference] = useState('')

  if (!f) return null

  const payer = (mode) =>
    executer((api) => api.post(`/factures/${f.id}/payer`, { mode, montant: montant || null, reference: reference || null })).then(() => {
      setMontant('')
      setReference('')
      recharger()
      onPayee?.()
    }).catch(() => {})

  return (
    <Fenetre titre={`Facture ${f.numero}`} large onFermer={onFermer}
      pied={<>
        <button className="btn" onClick={() => window.print()}>Imprimer</button>
        <span className="espace" />
        <button className="btn" onClick={onFermer}>Fermer</button>
      </>}>
      <div className="ligne">
        <Statut valeur={f.statut} />
        <span className="muet">Facture de séjour · {f.client} · {dateHeure(f.created_at)}</span>
      </div>
      <table className="tableau">
        <thead>
          <tr><th>Libellé</th><th className="nombre">Qté</th><th className="nombre">P.U. TTC</th><th className="nombre">TVA</th><th className="nombre">Total TTC</th></tr>
        </thead>
        <tbody>
          {f.lignes.map((l) => (
            <tr key={l.id}>
              <td>{l.libelle}</td>
              <td className="nombre">{nombre(l.quantite)}</td>
              <td className="nombre">{mad(l.prix_unitaire_ttc)}</td>
              <td className="nombre">{nombre(l.tva_taux)} %</td>
              <td className="nombre">{mad(l.montant_ttc)}</td>
            </tr>
          ))}
        </tbody>
        <tfoot>
          <tr><td colSpan={4} className="nombre">Total HT</td><td className="nombre">{mad(f.total_ht)}</td></tr>
          <tr><td colSpan={4} className="nombre">TVA</td><td className="nombre">{mad(f.total_tva)}</td></tr>
          <tr><td colSpan={4} className="nombre gras">Total TTC</td><td className="nombre gras">{mad(f.total_ttc)}</td></tr>
        </tfoot>
      </table>

      {f.paiements.length > 0 && (
        <p className="muet">Paiements : {f.paiements.map((p) => `${libelleMode(p.mode)} ${mad(p.montant)}${p.reference ? ` (${p.reference})` : ''}`).join(' · ')}</p>
      )}

      <Erreur erreur={erreur} onFermer={() => setErreur(null)} />
      {f.statut === 'A_PAYER' && peut('CAI') && (
        <div className="carte carte-corps encaissement">
          <div className="ligne">
            <h3>Enregistrer le paiement</h3>
            <span className="espace" />
            <span>Reste à payer : <strong>{mad(f.reste_a_payer)}</strong></span>
          </div>
          <div className="ligne">
            <input type="number" step="0.01" placeholder={`Montant (vide = ${Number(f.reste_a_payer).toFixed(2)})`} value={montant} onChange={(e) => setMontant(e.target.value)} style={{ width: 200 }} />
            <input placeholder="Référence (n° de chèque, virement…)" value={reference} onChange={(e) => setReference(e.target.value)} style={{ width: 240 }} />
          </div>
          <div className="ligne">
            {MODES.map(([m, l]) => <button key={m} className="btn btn-primaire" disabled={occupe} onClick={() => payer(m)}>{l}</button>)}
          </div>
        </div>
      )}
      {f.statut === 'A_PAYER' && !peut('CAI') && <p className="muet">Le paiement est enregistré par le caissier.</p>}
    </Fenetre>
  )
}
