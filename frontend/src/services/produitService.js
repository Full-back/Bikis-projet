import api from './api'
import { produitsParId } from '../data/noticesMedicaments'
import { getPositionRapide } from './pharmacieService'

/**
 * Fiche produit (scan de code-barres) : GET /api/medicaments/{code}
 * La page demande fiche + disponibilités + alternatives en même temps :
 * on ne fait qu'UN appel par code (la promesse est partagée quelques secondes).
 */
const enCours = new Map()

function chargerFiche(code) {
  const cle = String(code)
  if (!enCours.has(cle)) {
    const promesse = (async () => {
      const position = await getPositionRapide()
      const params = position ? { lat: position.lat, lng: position.lng } : {}
      try {
        const { data } = await api.get(`/medicaments/${encodeURIComponent(cle)}`, { params })
        return data
      } catch (error) {
        if (error.response?.status === 404 || error.response?.status === 422) return null
        if (!error.response) throw new Error('Impossible de joindre le serveur. Vérifiez votre connexion.')
        throw new Error('La fiche du médicament est temporairement indisponible.')
      }
    })()
    enCours.set(cle, promesse)
    // Oublie la promesse après 5 s (ou tout de suite en cas d'erreur) pour avoir des stocks frais
    promesse.then(() => setTimeout(() => enCours.delete(cle), 5000), () => enCours.delete(cle))
  }
  return enCours.get(cle)
}

/** Fiche + notice médicale (posologie, précautions...) si on en a une */
export async function getFicheMedicament(code) {
  const fiche = await chargerFiche(code)
  if (!fiche) return null
  const notice = produitsParId[fiche.id]
  return {
    ...fiche,
    notice: notice
      ? {
          indications: notice.indications,
          posologie: notice.posologie,
          administration: notice.administration,
          precautions: notice.precautions,
          contreIndications: notice.contreIndications,
          effetsIndesirables: notice.effetsIndesirables,
          signesAlerte: notice.signesAlerte,
          interactions: notice.interactions,
          conservation: notice.conservation,
          surdosage: notice.surdosage,
        }
      : null,
  }
}

export async function getDisponibilite(code) {
  return (await chargerFiche(code))?.disponibilites ?? []
}

export async function getAlternatives(code) {
  return (await chargerFiche(code))?.alternatives ?? []
}

export const getProduitParCode = getFicheMedicament

/** Codes de test (mode développement uniquement) : ceux du seeder Laravel */
export function getCodesDemonstration() {
  return Object.values(produitsParId).slice(0, 5).map((produit) => ({ code: produit.code, name: produit.nomCommercial }))
}
