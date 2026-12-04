import { computed, ref } from 'vue'
import { defineStore } from 'pinia'

/**
 * Cache des réservations reçues du serveur (la vraie source est l'API Laravel).
 * Rempli par services/reservationsService.js ; sert aux badges "prête"
 * (barre du bas, profil) et à l'écran de confirmation.
 */
export const useReservationsStore = defineStore('reservations', () => {
  const reservations = ref([])
  const pendingConfirmationId = ref(null)
  const charge = ref(false) // liste complète déjà reçue du serveur ?
  const readyCount = computed(() => reservations.value.filter((reservation) => reservation.statut === 'prete').length)

  function getReservationById(id) {
    return reservations.value.find((reservation) => reservation.id === String(id)) ?? null
  }

  /** Remplace toute la liste (après GET /reservations) */
  function remplacer(liste) {
    reservations.value = liste
    charge.value = true
  }

  /** Ajoute ou met à jour une réservation (après création, annulation...) */
  function enregistrer(reservation) {
    const index = reservations.value.findIndex((item) => item.id === reservation.id)
    if (index === -1) reservations.value.unshift(reservation)
    else reservations.value[index] = reservation
  }

  /** À appeler à la déconnexion : ne pas laisser les données du compte précédent */
  function vider() {
    reservations.value = []
    pendingConfirmationId.value = null
    charge.value = false
  }

  return { reservations, pendingConfirmationId, charge, readyCount, getReservationById, remplacer, enregistrer, vider }
})
