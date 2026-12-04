import api from './api'

/**
 * Recherche un médicament et les pharmacies qui l'ont en stock.
 * Appelle GET /api/medicaments/recherche (Laravel).
 *
 * @param {string} query            Texte saisi (nom, DCI, code-barres...)
 * @param {{lat:number,lng:number}|null} position  Position GPS du client (facultative)
 * @returns {Promise<{medicines: Array, pharmacies: Array, alternatives: string[]}>}
 */
export async function getPharmaciesParMedicament(query, position = null) {
  const params = { q: query }
  if (position) {
    params.lat = position.lat
    params.lng = position.lng
  }

  try {
    const { data } = await api.get('/medicaments/recherche', { params })
    return data
  } catch (error) {
    // Pas de réponse du tout : serveur éteint ou pas de réseau
    if (!error.response) {
      throw new Error('Impossible de joindre le serveur. Vérifiez votre connexion.')
    }
    if (error.response.status === 422) {
      throw new Error('Saisissez au moins 2 caractères.')
    }
    if (error.response.status === 429) {
      throw new Error('Trop de recherches. Patientez une minute.')
    }
    throw new Error('La recherche est temporairement indisponible.')
  }
}
