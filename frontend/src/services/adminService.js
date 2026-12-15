import api from './api'

/**
 * Appels de l'administration (/api/admin/*). Compte administrateur obligatoire,
 * et chaque groupe exige son autorisation (pharmacies, utilisateurs, roles...).
 * Chaque fonction renvoie les données ou lance une Error avec un message lisible.
 */
function messageErreur(error, defaut) {
  if (!error.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.'
  const { status, data } = error.response
  if (status === 404) return 'Élément introuvable.'
  if (status === 429) return 'Trop de requêtes. Patientez un instant.'
  if (status === 422 && data?.errors) return Object.values(data.errors).flat()[0]
  return data?.message || defaut
}

async function appel(promesse, defaut) {
  try {
    const { data } = await promesse
    return data
  } catch (error) {
    throw new Error(messageErreur(error, defaut))
  }
}

// Retire les filtres vides pour garder des URL propres
const nettoyer = (params) => Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined))

// Pharmacies
export const getPharmacies = (filtres = {}) => appel(api.get('/admin/pharmacies', { params: nettoyer(filtres) }), 'Impossible de charger les pharmacies.')
export const getPharmacie = (id) => appel(api.get(`/admin/pharmacies/${id}`), 'Impossible de charger la pharmacie.')
export const activerPharmacie = (id) => appel(api.post(`/admin/pharmacies/${id}/activer`), 'Activation impossible.')
export const suspendrePharmacie = (id, motif) => appel(api.post(`/admin/pharmacies/${id}/suspendre`, { motif }), 'Suspension impossible.')
export const reactiverPharmacie = (id) => appel(api.post(`/admin/pharmacies/${id}/reactiver`), 'Réactivation impossible.')
export const supprimerPharmacie = (id, motif, confirmation) =>
  appel(api.delete(`/admin/pharmacies/${id}`, { data: { motif, confirmation } }), 'Suppression impossible.')

// Utilisateurs
export const getUtilisateurs = (filtres = {}) => appel(api.get('/admin/utilisateurs', { params: nettoyer(filtres) }), 'Impossible de charger les utilisateurs.')
export const getUtilisateur = (id) => appel(api.get(`/admin/utilisateurs/${id}`), 'Impossible de charger ce compte.')
export const suspendreUtilisateur = (id, motif) => appel(api.post(`/admin/utilisateurs/${id}/suspendre`, { motif }), 'Suspension impossible.')
export const supprimerUtilisateur = (id, motif, confirmation) =>
  appel(api.delete(`/admin/utilisateurs/${id}`, { data: { motif, confirmation } }), 'Suppression impossible.')
export const reactiverUtilisateur = (id) => appel(api.post(`/admin/utilisateurs/${id}/reactiver`), 'Réactivation impossible.')

// Rôles et autorisations
export const getRoles = () => appel(api.get('/admin/roles'), 'Impossible de charger les rôles.')
export const changerRole = (id, { role, pharmacieId = null, permissions = [] }) =>
  appel(api.put(`/admin/utilisateurs/${id}/role`, { role, pharmacie_id: pharmacieId, permissions }), 'Modification du rôle impossible.')

// Médicaments proposés par les pharmacies (en attente de validation)
export const getMedicamentsEnAttente = (filtres = {}) => appel(api.get('/admin/medicaments', { params: nettoyer(filtres) }), 'Impossible de charger les médicaments.')
export const chercherCatalogue = (q) => appel(api.get('/admin/medicaments/catalogue', { params: { q } }), 'Recherche impossible.')
export const modifierMedicament = (id, champs) => appel(api.put(`/admin/medicaments/${id}`, champs), 'Modification impossible.')
export const validerMedicaments = (ids) => appel(api.post('/admin/medicaments/valider', ids === 'tous' ? { tous: true } : { ids }), 'Validation impossible.')
export const refuserMedicaments = (ids) => appel(api.post('/admin/medicaments/refuser', { ids }), 'Refus impossible.')
export const fusionnerMedicament = (id, cible) => appel(api.post(`/admin/medicaments/${id}/fusionner`, { cible }), 'Fusion impossible.')

// Activités, statistiques, paramètres
export const getActivites = (filtres = {}) => appel(api.get('/admin/activites', { params: nettoyer(filtres) }), 'Impossible de charger le journal.')
export const getStatistiques = (jours = 30) => appel(api.get('/admin/statistiques', { params: { jours } }), 'Impossible de charger les statistiques.')
export const getParametres = () => appel(api.get('/admin/parametres'), 'Impossible de charger les paramètres.')
export const majParametres = (valeurs) => appel(api.put('/admin/parametres', valeurs), 'Impossible d’enregistrer les paramètres.')

// Public : inscription d'une pharmacie et réglages publics
export const getParametresPublics = () => appel(api.get('/parametres/publics'), 'Impossible de charger les réglages.')
export const inscrirePharmacie = (form) => appel(api.post('/pro/inscription', form), 'Inscription impossible.')
