import { useState } from 'react'
import { Onglets, Page, Statut, Tableau } from '../../ui/composants'
import { dateHeure, mad } from '../../ui/format'
import { useApi } from '../../ui/useApi'
import FenetreFacture from './FenetreFacture'
import { libelleMode } from './modes'

function Paiements() {
  const { donnees } = useApi('/paiements', { params: { per_page: 200 } })
  return (
    <>
      <div className="carte">
        <Tableau lignes={donnees?.data} vide="Aucun paiement."
          colonnes={[
            { titre: 'Date', rendu: (p) => dateHeure(p.created_at) },
            { titre: 'Facture', rendu: (p) => p.facture.numero },
            { titre: 'Client', rendu: (p) => p.facture.client },
            { titre: 'Mode', rendu: (p) => libelleMode(p.mode) },
            { titre: 'Référence', rendu: (p) => p.reference ?? '—' },
            { titre: 'Caissier', rendu: (p) => p.caissier?.name },
            { titre: 'Montant', nombre: true, rendu: (p) => mad(p.montant) },
          ]} />
      </div>
      {donnees && <p className="muet" style={{ textAlign: 'right' }}>{donnees.meta.total} paiements · {mad(donnees.meta.total_montant)}</p>}
    </>
  )
}

export default function Factures() {
  const [filtre, setFiltre] = useState('A_PAYER')
  const { donnees, recharger } = useApi(filtre === 'paiements' ? null : '/factures', { params: { statut: filtre || undefined, per_page: 200 }, intervalle: 15000 })
  const [ouverte, setOuverte] = useState(null)
  const factures = donnees?.data
  const total = factures?.reduce((t, f) => t + Number(f.total_ttc), 0) ?? 0

  return (
    <Page titre="Facturation et paiements" sousTitre="Factures de séjour (hébergement et options repas) et encaissements">
      <Onglets actif={filtre} onChange={setFiltre} onglets={[['A_PAYER', 'À encaisser'], ['PAYEE', 'Payées'], ['', 'Toutes'], ['paiements', 'Journal des paiements']]} />
      {filtre === 'paiements' ? <Paiements /> : (
        <>
          <div className="carte">
            <Tableau
              lignes={factures}
              onClic={(f) => setOuverte(f.id)}
              vide="Aucune facture."
              colonnes={[
                { titre: 'N°', cle: 'numero' },
                { titre: 'Date', rendu: (f) => dateHeure(f.created_at) },
                { titre: 'Client', cle: 'client' },
                { titre: 'Chambre', rendu: (f) => f.reservation?.chambre?.numero ?? '—' },
                { titre: 'Séjour', rendu: (f) => <Statut valeur={f.reservation?.statut} /> },
                { titre: 'Statut', rendu: (f) => <Statut valeur={f.statut} /> },
                { titre: 'Total TTC', nombre: true, rendu: (f) => mad(f.total_ttc) },
              ]}
            />
          </div>
          {factures?.length > 0 && <p className="muet" style={{ textAlign: 'right' }}>{factures.length} factures · {mad(total)}</p>}
        </>
      )}
      {ouverte && <FenetreFacture factureId={ouverte} onFermer={() => setOuverte(null)} onPayee={recharger} />}
    </Page>
  )
}
