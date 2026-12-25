import { Indicateur, Page, Squelette, Statut, Tableau } from '../../ui/composants'
import { date, mad, nombre } from '../../ui/format'
import { useApi } from '../../ui/useApi'

// Histogramme CSS simple : une barre par jour.
function Histogramme({ points, format }) {
  const max = Math.max(1, ...points.map((p) => p.valeur))
  return (
    <div className="histogramme">
      {points.map((p) => (
        <div key={p.jour} className="histo-col" title={`${date(p.jour)} : ${format(p.valeur)}`}>
          <div className="histo-barres"><div className="histo-sejour" style={{ height: `${(100 * p.valeur) / max}%` }} /></div>
          <span className="muet">{new Date(`${p.jour}T12:00:00Z`).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric' })}</span>
        </div>
      ))}
    </div>
  )
}

export default function TableauDeBord() {
  const { donnees: d } = useApi('/tableau-de-bord', { intervalle: 30000 })
  if (!d) return <Squelette lignes={8} />

  const ventes = d.occupation_par_jour.map((o) => ({ jour: o.jour, valeur: Number(d.ventes_par_jour.find((v) => v.jour === o.jour)?.ttc ?? 0) }))
  const occupation = d.occupation_par_jour.map((o) => ({ jour: o.jour, valeur: o.chambres }))

  return (
    <Page titre="Tableau de bord" sousTitre={`Du ${date(d.du)} au ${date(d.au)} · mis à jour toutes les 30 s`}>
      <div className="indicateurs">
        <Indicateur titre="Taux d'occupation" valeur={`${nombre(d.occupation.taux, 1)} %`} detail={`${d.occupation.occupees} chambres occupées sur ${d.occupation.total}`} />
        <Indicateur titre="Chiffre d'affaires (TTC)" valeur={mad(d.ca_ttc)} detail={`${d.nb_factures} factures de séjour`} />
        <Indicateur titre="dont options repas" valeur={mad(d.ca_options)} detail="petit-déjeuner et déjeuner" />
        <Indicateur titre="Prix moyen par nuit" valeur={mad(d.prix_moyen_nuit)} />
        <Indicateur titre="Encaissé" valeur={mad(d.encaisse)} ton="ok" />
        <Indicateur titre="Reste à encaisser" valeur={mad(d.a_encaisser)} ton={Number(d.a_encaisser) > 0 ? 'attention' : ''} />
        <Indicateur titre="Valeur du stock" valeur={mad(d.valeur_stock)} detail={`Consommé au ménage : ${mad(d.conso_menage)}`} />
        <Indicateur titre="Ménage" valeur={d.menages.a_attribuer + d.menages.en_cours + d.menages.a_controler}
          detail={`${d.menages.a_attribuer} à attribuer, ${d.menages.en_cours} en cours, ${d.menages.a_controler} à contrôler · ${d.menages.faits_periode} faits sur la période`} />
      </div>

      <div className="grille" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(360px, 1fr))' }}>
        <div className="carte carte-corps">
          <h2>Chambres occupées par nuit</h2>
          <Histogramme points={occupation} format={(v) => `${v} chambres`} />
        </div>
        <div className="carte carte-corps">
          <h2>Facturation par jour (TTC)</h2>
          <Histogramme points={ventes} format={mad} />
        </div>
      </div>

      <div className="grille" style={{ gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))' }}>
        <div className="carte carte-corps">
          <h2>État des chambres</h2>
          {Object.entries(d.etats_chambres).map(([etat, n]) => <div key={etat} className="ligne"><Statut valeur={etat} /><span className="espace" /><strong>{n}</strong></div>)}
        </div>
        <div className="carte carte-corps">
          <h2>Arrivées du jour</h2>
          <Tableau vide="Aucune arrivée prévue." lignes={d.arrivees_du_jour}
            colonnes={[{ titre: 'Client', rendu: (r) => `${r.client.prenom} ${r.client.nom}` }, { titre: 'Chambre', rendu: (r) => <>{r.chambre.numero} <Statut valeur={r.chambre.etat} /></> }]} />
        </div>
        <div className="carte carte-corps">
          <h2>Départs du jour</h2>
          <Tableau vide="Aucun départ aujourd'hui." lignes={d.departs_du_jour}
            colonnes={[{ titre: 'Client', rendu: (r) => `${r.client.prenom} ${r.client.nom}` }, { titre: 'Chambre', rendu: (r) => r.chambre.numero }]} />
        </div>
        <div className="carte carte-corps">
          <h2>Alertes de stock</h2>
          <Tableau vide="Aucun produit sous le seuil." lignes={d.alertes_stock}
            colonnes={[{ titre: 'Produit', cle: 'libelle' }, { titre: 'Reste', nombre: true, rendu: (a) => <span className="badge badge-danger">{nombre(a.quantite)} {a.unite}</span> }]} />
        </div>
      </div>
    </Page>
  )
}
