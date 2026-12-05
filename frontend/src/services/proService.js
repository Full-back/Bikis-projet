import api from './api'

/**
 * Appels de l'espace pharmacie (/api/pro/*). Compte pharmacien obligatoire.
 * Chaque fonction renvoie les données ou lance une Error avec un message lisible.
 */
function messageErreur(error, defaut) {
  if (!error.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.'
  const { status, data } = error.response
  if (status === 403) return 'Accès réservé aux pharmacies partenaires.'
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

// Tableau de bord & officine
export const getTableauDeBord = () => appel(api.get('/pro/tableau-de-bord'), 'Impossible de charger le tableau de bord.')
export const getStatistiquesPro = (jours = 30) => appel(api.get('/pro/statistiques', { params: { jours } }), 'Impossible de charger les statistiques.')
export const getOfficine =() => appel(api.get('/pro/officine'), 'Impossible de charger votre officine.')
export const majOfficine = (donnees) => appel(api.put('/pro/officine', donnees), 'Impossible d’enregistrer les informations.')

// Catalogue & stocks
export const getStocks = ({ q = '', statut = '' } = {}) =>
  appel(api.get('/pro/stocks', { params: { ...(q.trim() ? { q: q.trim() } : {}), ...(statut ? { statut } : {}) } }), 'Impossible de charger vos stocks.')
export const getCatalogue = (q = '') =>
  appel(api.get('/pro/catalogue', { params: q.trim() ? { q: q.trim() } : {} }), 'Impossible de charger le catalogue.')
export const ajouterStock = ({ medicament, prixUnitaire, quantite }) =>
  appel(api.post('/pro/stocks', { medicament, prix_unitaire: prixUnitaire, quantite }), 'Impossible d’ajouter ce médicament.')
// Import Excel / CSV : aperçu (rien n'est modifié) puis application
function formulaireImport(fichier, extra = {}) {
  const donnees = new FormData()
  donnees.append('fichier', fichier)
  Object.entries(extra).forEach(([cle, valeur]) => donnees.append(cle, valeur))
  return donnees
}
export const apercuImport = (fichier) =>
  appel(api.post('/pro/stocks/import', formulaireImport(fichier, { appliquer: 0 })), 'Impossible de lire ce fichier.')
export const appliquerImport = (fichier, absentsEnRupture = false) =>
  appel(api.post('/pro/stocks/import', formulaireImport(fichier, { appliquer: 1, absents_en_rupture: absentsEnRupture ? 1 : 0 })), 'Impossible d’enregistrer l’import.')

// Téléchargement du stock actuel en Excel (sert aussi de modèle)
export async function telechargerStockExcel() {
  const reponse = await appel(api.get('/pro/stocks/export', { responseType: 'blob' }), 'Téléchargement impossible.')
  const lien = document.createElement('a')
  lien.href = URL.createObjectURL(reponse)
  lien.download = `stock-bikis-${new Date().toISOString().slice(0, 10)}.xlsx`
  lien.click()
  setTimeout(() => URL.revokeObjectURL(lien.href), 1000)
}

// Mise à jour rapide :[{ id, quantite, prixUnitaire }, ...] en une seule requête (tout ou rien)
export const majStocksGroupee = (lignes) =>
  appel(api.patch('/pro/stocks', { stocks: lignes.map((l) => ({ id: l.id, quantite: l.quantite, prix_unitaire: l.prixUnitaire })) }), 'Impossible d’enregistrer les stocks.')
export const majStock =(id, { prixUnitaire, quantite }) =>
  appel(api.patch(`/pro/stocks/${id}`, {
    ...(prixUnitaire !== undefined ? { prix_unitaire: prixUnitaire } : {}),
    ...(quantite !== undefined ? { quantite } : {}),
  }), 'Impossible de mettre à jour ce stock.')
export const retirerStock = (id) => appel(api.delete(`/pro/stocks/${id}`), 'Impossible de retirer ce médicament.')

// Réservations
export const getReservationsPro = (filtre = 'a-traiter') =>
  appel(api.get('/pro/reservations', { params: { filtre } }), 'Impossible de charger les demandes.')
export const getReservationPro = (id) => appel(api.get(`/pro/reservations/${id}`), 'Impossible de charger cette demande.')
export const getReservationParCode = (code) =>
  appel(api.get(`/pro/reservations/code/${encodeURIComponent(code.trim().toUpperCase())}`), 'Aucune réservation avec ce code.')
export const accepterReservation = (id) => appel(api.post(`/pro/reservations/${id}/accepter`), 'Impossible d’accepter cette demande.')
export const refuserReservation = (id, motif, details = '') =>
  appel(api.post(`/pro/reservations/${id}/refuser`, { motif, details }), 'Impossible de refuser cette demande.')
export const marquerPrete = (id) => appel(api.post(`/pro/reservations/${id}/prete`), 'Impossible de marquer la commande prête.')
export const marquerRecuperee = (id, code) =>
  appel(api.post(`/pro/reservations/${id}/recuperee`, { code }), 'Impossible de valider le retrait.')

/** Libellés et couleurs des statuts, côté pharmacie */
export const statutsPro = {
  attente: { label: 'À traiter', tone: 'warning' },
  acceptee: { label: 'En préparation', tone: 'info' },
  prete: { label: 'Prête · attend le client', tone: 'success' },
  recuperee: { label: 'Récupérée', tone: 'muted' },
  refusee: { label: 'Refusée', tone: 'danger' },
  annulee: { label: 'Annulée par le client', tone: 'muted' },
  expiree: { label: 'Expirée', tone: 'muted' },
}
