import { computed, ref } from 'vue'

/**
 * Rappels de prise de médicaments, enregistrés sur l'appareil (localStorage).
 * Pas besoin de serveur ni de compte : chacun garde ses traitements sur son téléphone.
 *
 * Un rappel :
 * { id, medicament, dose, heures: ['08:00', '20:00'], debut: 'AAAA-MM-JJ', jours: 7 | null,
 *   prises: { 'AAAA-MM-JJ': ['08:00'] } }   // prises cochées, par jour
 */
const CLE = 'bikis_rappels'

function lire() {
  try {
    return JSON.parse(localStorage.getItem(CLE) ?? '[]')
  } catch {
    return []
  }
}

// Partagé dans toute l'app (accueil, cloche, page Rappels)
const rappels = ref(lire())
// Mis à jour chaque minute pour que les rappels "dus" apparaissent sans recharger
const maintenant = ref(new Date())
setInterval(() => { maintenant.value = new Date() }, 60000)

function sauver() {
  localStorage.setItem(CLE, JSON.stringify(rappels.value))
}

/** Date locale au format AAAA-MM-JJ */
export function jourLocal(date = new Date()) {
  return date.toLocaleDateString('fr-CA')
}

function heureLocale(date) {
  return date.toTimeString().slice(0, 5) // "HH:MM"
}

/** Le traitement est-il en cours ce jour-là ? */
function actifLe(rappel, jour) {
  if (jour < rappel.debut) return false
  if (!rappel.jours) return true // sans fin
  const fin = new Date(`${rappel.debut}T00:00:00`)
  fin.setDate(fin.getDate() + rappel.jours - 1)
  return jour <= jourLocal(fin)
}

/** Dernier jour du traitement (AAAA-MM-JJ) ou null si sans fin */
export function dernierJour(rappel) {
  if (!rappel.jours) return null
  const fin = new Date(`${rappel.debut}T00:00:00`)
  fin.setDate(fin.getDate() + rappel.jours - 1)
  return jourLocal(fin)
}

export function useRappels() {
  const aujourdhui = computed(() => jourLocal(maintenant.value))

  /** Prises prévues aujourd'hui, triées par heure */
  const prisesDuJour = computed(() => {
    const jour = aujourdhui.value
    const heureActuelle = heureLocale(maintenant.value)
    return rappels.value
      .filter((rappel) => actifLe(rappel, jour))
      .flatMap((rappel) => rappel.heures.map((heure) => ({
        rappelId: rappel.id,
        medicament: rappel.medicament,
        dose: rappel.dose,
        heure,
        prise: (rappel.prises?.[jour] ?? []).includes(heure),
        due: heure <= heureActuelle,
      })))
      .sort((a, b) => a.heure.localeCompare(b.heure))
  })

  /** Prises dont l'heure est passée et pas encore cochées (pour la cloche) */
  const prisesEnAttente = computed(() => prisesDuJour.value.filter((p) => p.due && !p.prise))

  /** Traitements terminés (on les garde pour l'historique, mais à part) */
  const enCours = computed(() => rappels.value.filter((r) => !dernierJour(r) || dernierJour(r) >= aujourdhui.value))
  const termines = computed(() => rappels.value.filter((r) => dernierJour(r) && dernierJour(r) < aujourdhui.value))

  function ajouter({ medicament, dose, heures, jours }) {
    rappels.value = [...rappels.value, {
      id: `${Date.now()}`,
      medicament: medicament.trim(),
      dose: dose.trim(),
      heures: [...new Set(heures)].sort(),
      debut: aujourdhui.value,
      jours: jours ? Number(jours) : null,
      prises: {},
    }]
    sauver()
  }

  function supprimer(id) {
    rappels.value = rappels.value.filter((rappel) => rappel.id !== id)
    sauver()
  }

  /** Coche / décoche une prise d'aujourd'hui */
  function basculerPrise(rappelId, heure) {
    const jour = aujourdhui.value
    rappels.value = rappels.value.map((rappel) => {
      if (rappel.id !== rappelId) return rappel
      const prisesJour = rappel.prises?.[jour] ?? []
      const nouvelles = prisesJour.includes(heure) ? prisesJour.filter((h) => h !== heure) : [...prisesJour, heure]
      // On ne garde que les 30 derniers jours d'historique
      const prises = Object.fromEntries(Object.entries({ ...rappel.prises, [jour]: nouvelles }).sort().slice(-30))
      return { ...rappel, prises }
    })
    sauver()
  }

  return { rappels, enCours, termines, prisesDuJour, prisesEnAttente, aujourdhui, ajouter, supprimer, basculerPrise }
}
