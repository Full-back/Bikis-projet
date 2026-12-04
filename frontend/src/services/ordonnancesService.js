import api from './api'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'

/**
 * Historique des ordonnances du client (API Laravel, compte obligatoire).
 * Seule la liste des médicaments est gardée, pas la photo.
 */

function messageErreur(error, defaut) {
  if (!error.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.'
  return error.response.data?.message || defaut
}

/** GET /api/ordonnances */
export async function getOrdonnances() {
  try {
    const { data } = await api.get('/ordonnances')
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'Impossible de charger vos ordonnances.'))
  }
}

/** GET /api/ordonnances/{id} -> l'ordonnance, ou null si introuvable */
export async function getOrdonnanceParId(id) {
  if (!/^\d+$/.test(String(id))) return null // anciens identifiants fictifs ("ordonnance-1")
  try {
    const { data } = await api.get(`/ordonnances/${id}`)
    return data
  } catch (error) {
    if (error.response?.status === 404) return null
    throw new Error(messageErreur(error, 'Impossible de charger cette ordonnance.'))
  }
}

/**
 * POST /api/ordonnances — enregistre les médicaments lus lors d'un scan.
 * @param {Array<{nom:string, dosage?:string, quantite?:number, posologie?:string, medicamentId?:string}>} medicaments
 */
export async function enregistrerOrdonnance(medicaments, { medecin = null } = {}) {
  const lignes = medicaments
    .filter((m) => m.nom?.trim())
    .slice(0, 20)
    .map((m) => ({
      nom: m.nom.trim().slice(0, 150),
      dosage: m.dosage ? String(m.dosage).slice(0, 60) : null,
      quantite: Math.min(Math.max(Number(m.quantite) || 1, 1), 10),
      posologie: m.posologie ? String(m.posologie).slice(0, 200) : null,
      medicamentId: m.medicamentId ?? null,
    }))
  if (!lignes.length) return null

  try {
    const { data } = await api.post('/ordonnances', { medicaments: lignes, medecin })
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'Impossible d’enregistrer l’ordonnance.'))
  }
}

/** PATCH /api/ordonnances/{id} — "en_cours" ou "terminee" */
export async function changerStatutOrdonnance(id, statut) {
  try {
    const { data } = await api.patch(`/ordonnances/${id}`, { statut })
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'Impossible de modifier cette ordonnance.'))
  }
}

/** DELETE /api/ordonnances/{id} */
export async function supprimerOrdonnance(id) {
  try {
    await api.delete(`/ordonnances/${id}`)
    return true
  } catch (error) {
    if (error.response?.status === 404) return true // déjà supprimée
    throw new Error(messageErreur(error, 'Impossible de supprimer cette ordonnance.'))
  }
}

/**
 * Prépare une nouvelle recherche à partir d'une ordonnance enregistrée.
 * Les médicaments reconnus gardent leur identifiant de la base.
 */
export async function relancerRecherche(id) {
  const ordonnance = await getOrdonnanceParId(id)
  if (!ordonnance) return null

  const store = useOrdonnanceStore()
  store.medicines = ordonnance.medicaments.map((medicine, index) => ({
    id: medicine.medicamentId ?? `ordonnance-${id}-${index}`,
    name: medicine.nom,
    dosage: medicine.dosage,
    quantity: medicine.quantite ?? 1,
  }))
  store.selectedSearchMedicineId = null
  store.ordonnanceId = ordonnance.id

  return { query: ordonnance.medicaments[0]?.nom ?? '' }
}
