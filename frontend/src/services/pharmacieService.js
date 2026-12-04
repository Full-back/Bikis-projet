import api from './api'

/**
 * Récupère la fiche d'une pharmacie et ses stocks.
 * Appelle GET /api/pharmacies/{slug} (Laravel).
 *
 * @param {string} slug  Identifiant texte, ex : "jagger"
 * @param {{lat:number,lng:number}|null} position  Position GPS du client (facultative)
 * @returns {Promise<Object|null>}  La pharmacie, ou null si elle n'existe pas
 */
export async function getPharmacie(slug, position = null) {
  const params = position ? { lat: position.lat, lng: position.lng } : {}

  try {
    const { data } = await api.get(`/pharmacies/${encodeURIComponent(slug)}`, { params })
    return data
  } catch (error) {
    if (error.response?.status === 404) return null
    if (!error.response) {
      throw new Error('Impossible de joindre le serveur. Vérifiez votre connexion.')
    }
    throw new Error('Impossible de charger cette pharmacie.')
  }
}

/**
 * Liste des pharmacies : ouvertes d'abord, puis les plus proches.
 * GET /api/pharmacies
 * @param {{position?: {lat:number,lng:number}|null, garde?: boolean, q?: string}} options
 */
export async function getPharmacies({ position = null, garde = false, q = '' } = {}) {
  const params = {}
  if (position) Object.assign(params, { lat: position.lat, lng: position.lng })
  if (garde) params.garde = 1
  if (q.trim()) params.q = q.trim()

  try {
    const { data } = await api.get('/pharmacies', { params })
    return data
  } catch (error) {
    if (!error.response) throw new Error('Impossible de joindre le serveur. Vérifiez votre connexion.')
    throw new Error('Impossible de charger les pharmacies.')
  }
}

/**
 * Position GPS du client si elle est disponible rapidement, sinon null.
 * N'affiche pas de nouvelle demande si l'utilisateur a déjà refusé.
 */
export function getPositionRapide(timeout = 3000) {
  if (!navigator.geolocation) return Promise.resolve(null)
  return new Promise((resolve) => {
    navigator.geolocation.getCurrentPosition(
      (position) => resolve({ lat: position.coords.latitude, lng: position.coords.longitude }),
      () => resolve(null),
      { timeout, maximumAge: 300000 },
    )
  })
}
