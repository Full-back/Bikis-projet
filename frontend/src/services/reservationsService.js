import api from './api'
import { useReservationsStore } from '../stores/reservationsStore'

/** Message clair à partir d'une erreur axios */
function messageErreur(error, defaut) {
  if (!error.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.'
  if (error.response.status === 401) return 'Connectez-vous pour accéder à vos réservations.'
  if (error.response.status === 429) return 'Trop de demandes. Patientez un moment.'
  // Erreur de validation Laravel (ex : médicament plus disponible)
  const erreurs = error.response.data?.errors
  if (erreurs) return Object.values(erreurs).flat()[0]
  return error.response.data?.message || defaut
}

/** GET /api/reservations?filtre=toutes|en-cours|terminees */
export async function getReservations(filtre = 'toutes', store = useReservationsStore()) {
  try {
    const { data } = await api.get('/reservations', { params: { filtre } })
    if (filtre === 'toutes') store.remplacer(data)
    else data.forEach(store.enregistrer)
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'Impossible de charger vos réservations.'))
  }
}

/** GET /api/reservations/{id}  -> la réservation, ou null si introuvable */
export async function getReservationParId(id, store = useReservationsStore()) {
  // Anciens identifiants fictifs ("reservation-101") : n'existent pas en base
  if (!/^\d+$/.test(String(id))) return null
  try {
    const { data } = await api.get(`/reservations/${id}`)
    store.enregistrer(data)
    return data
  } catch (error) {
    if (error.response?.status === 404) return null
    throw new Error(messageErreur(error, 'Le suivi est temporairement indisponible.'))
  }
}

/**
 * POST /api/reservations
 * On envoie seulement les identifiants et quantités : le serveur calcule les prix.
 * @param {{pharmacyId: string, medicines: Array<{id: string, quantity?: number}>}} details
 */
export async function creerReservation({ pharmacyId, medicines, ordonnanceId = null }, store = useReservationsStore()) {
  try {
    const { data } = await api.post('/reservations', {
      pharmacie: pharmacyId,
      medicaments: medicines.map((medicine) => ({ id: medicine.id, quantite: medicine.quantity ?? medicine.quantite ?? 1 })),
      // Ordonnance enregistrée d'où vient la réservation (facultatif)
      ...(ordonnanceId && /^\d+$/.test(String(ordonnanceId)) ? { ordonnance: Number(ordonnanceId) } : {}),
    })
    store.enregistrer(data)
    store.pendingConfirmationId = data.id
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'La réservation n’a pas pu être envoyée. Réessayez.'))
  }
}

/** POST /api/reservations/{id}/annuler */
export async function annulerReservation(id, store = useReservationsStore()) {
  try {
    const { data } = await api.post(`/reservations/${id}/annuler`)
    store.enregistrer(data)
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'L’annulation a échoué. Réessayez.'))
  }
}

/** POST /api/reservations/{id}/simuler  (développement uniquement : remplace la pharmacie) */
export async function simulerReponsePharmacie(id, store = useReservationsStore()) {
  try {
    const { data } = await api.post(`/reservations/${id}/simuler`)
    store.enregistrer(data)
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'Simulation impossible.'))
  }
}
