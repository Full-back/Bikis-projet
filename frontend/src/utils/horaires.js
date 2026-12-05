/**
 * Outils pour les horaires par jour renvoyés par l'API :
 * [{ jour: 1, nom: 'Lundi', ouverture: '08:00', fermeture: '20:00' }, ..., { jour: 7, ouverture: null }]
 * (jour 1 = lundi ... 7 = dimanche, ouverture null = fermé)
 */
const heure = (hhmm) => hhmm.replace(':', 'h').replace(/h00$/, 'h')

/** Numéro du jour (1 = lundi ... 7 = dimanche) */
const jourIso = (date) => ((date.getDay() + 6) % 7) + 1

/** "aujourd'hui à 14h", "demain à 8h30", "lundi à 8h" — ou null si aucun jour ouvert */
export function prochaineOuverture(horaires, maintenant = new Date()) {
  if (!horaires?.length) return null
  const hhmm = `${String(maintenant.getHours()).padStart(2, '0')}:${String(maintenant.getMinutes()).padStart(2, '0')}`
  for (let decalage = 0; decalage < 8; decalage++) {
    const jour = ((jourIso(maintenant) - 1 + decalage) % 7) + 1
    const h = horaires.find((x) => x.jour === jour)
    if (!h?.ouverture || (decalage === 0 && h.ouverture <= hhmm)) continue
    const quand = decalage === 0 ? 'aujourd’hui' : decalage === 1 ? 'demain' : h.nom.toLowerCase()
    return `${quand} à ${heure(h.ouverture)}`
  }
  return null
}

/** Lignes prêtes à afficher, avec le jour courant marqué */
export function horairesSemaine(horaires, maintenant = new Date()) {
  return (horaires ?? []).map((h) => ({
    ...h,
    aujourdhui: h.jour === jourIso(maintenant),
    texte: h.ouverture ? `${heure(h.ouverture)} – ${heure(h.fermeture)}` : 'Fermé',
  }))
}
