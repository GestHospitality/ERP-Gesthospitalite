import { useState } from 'react'
import { Champ, Erreur, Fenetre, Page, Tableau } from './composants'
import { useAction, useApi } from './useApi'

// Liste + formulaire générique pour les tables de référence (fournisseurs, clients, employés…).
// champs : [{ cle, label, type: 'text'|'number'|'date'|'select'|'checkbox'|'password', options, optionsUrl, optionLibelle }]
function ChampFormulaire({ champ, valeur, onChange }) {
  const options = useApi(champ.optionsUrl ?? null, { params: { per_page: 500 } }).donnees?.data
  if (champ.type === 'checkbox') {
    return (
      <label className="ligne">
        <input type="checkbox" style={{ width: 'auto' }} checked={!!valeur} onChange={(e) => onChange(e.target.checked)} />
        {champ.label}
      </label>
    )
  }
  const liste = champ.options ?? options?.map((o) => [o.id, champ.optionLibelle ? champ.optionLibelle(o) : (o.libelle ?? o.nom ?? o.name)])
  return (
    <Champ label={champ.label}>
      {liste ? (
        <select value={valeur ?? ''} onChange={(e) => onChange(e.target.value === '' ? null : e.target.value)}>
          <option value="">—</option>
          {liste.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
        </select>
      ) : (
        <input type={champ.type ?? 'text'} step="any" value={valeur ?? ''} onChange={(e) => onChange(e.target.value)} />
      )}
    </Champ>
  )
}

export default function CrudPage({ titre, sousTitre, url, colonnes, champs, defaut = {}, lectureSeule = false, avantEnregistrer }) {
  const [recherche, setRecherche] = useState('')
  const { donnees, recharger } = useApi(url, { params: { q: recherche || undefined, per_page: 200 } })
  const [edition, setEdition] = useState(null)
  const { occupe, erreur, setErreur, executer } = useAction()

  const ouvrir = (objet) => {
    setErreur(null)
    setEdition(objet ? { ...objet } : { ...defaut })
  }

  const enregistrer = () =>
    executer((api) => {
      const corps = avantEnregistrer ? avantEnregistrer(edition) : edition
      return edition.id ? api.put(`${url}/${edition.id}`, corps) : api.post(url, corps)
    }).then(() => {
      setEdition(null)
      recharger()
    })

  const supprimer = () =>
    window.confirm('Supprimer cet élément ?') &&
    executer((api) => api.delete(`${url}/${edition.id}`)).then(() => {
      setEdition(null)
      recharger()
    })

  return (
    <Page
      titre={titre}
      sousTitre={sousTitre}
      actions={
        <>
          <input placeholder="Rechercher…" value={recherche} onChange={(e) => setRecherche(e.target.value)} style={{ width: 220 }} />
          {!lectureSeule && <button className="btn btn-primaire" onClick={() => ouvrir(null)}>+ Ajouter</button>}
        </>
      }
    >
      <div className="carte">
        <Tableau colonnes={colonnes} lignes={donnees?.data} onClic={lectureSeule ? undefined : ouvrir} />
      </div>
      {edition && (
        <Fenetre
          titre={edition.id ? `Modifier` : `Ajouter`}
          onFermer={() => setEdition(null)}
          pied={
            <>
              {edition.id && <button className="btn btn-danger" onClick={supprimer} disabled={occupe}>Supprimer</button>}
              <span className="espace" />
              <button className="btn" onClick={() => setEdition(null)}>Annuler</button>
              <button className="btn btn-primaire" onClick={enregistrer} disabled={occupe}>Enregistrer</button>
            </>
          }
        >
          <Erreur erreur={erreur} />
          <div className="formulaire">
            {champs.map((c) => (
              <ChampFormulaire key={c.cle} champ={c} valeur={edition[c.cle]} onChange={(v) => setEdition((e) => ({ ...e, [c.cle]: v }))} />
            ))}
          </div>
        </Fenetre>
      )}
    </Page>
  )
}
