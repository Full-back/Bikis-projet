import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { pharmaciesMock, reservationsMock } from '../mocks/pharmacyDetailMock'

function makeCode() {
  return Math.random().toString(36).slice(2, 8).toUpperCase().padEnd(6, '0')
}

export const useReservationsStore = defineStore('reservations', () => {
  const reservations = ref(reservationsMock.map((reservation) => ({
    ...reservation,
    medicaments: reservation.medicaments.map((medicine) => ({ ...medicine })),
    historique: reservation.historique.map((step) => ({ ...step })),
  })))
  const pendingConfirmationId = ref(null)
  const readyCount = computed(() => reservations.value.filter((reservation) => reservation.statut === 'prete').length)

  function getReservationById(id) {
    return reservations.value.find((reservation) => reservation.id === id) ?? null
  }

  function createReservation({ pharmacyId, ordonnanceId = null, medicines }) {
    const pharmacy = pharmaciesMock.find((item) => item.id === pharmacyId)
    if (!pharmacy || !medicines.length) return null
    const now = new Date().toISOString()
    const selectedMedicines = medicines.map((medicine) => ({
      nom: medicine.name ?? medicine.nom,
      dosage: medicine.dosage,
      quantite: medicine.quantity ?? medicine.quantite ?? 1,
      prixUnitaire: medicine.prixUnitaire,
    }))
    const reservation = {
      id: `reservation-${Date.now()}`,
      pharmacieId: pharmacyId,
      ordonnanceId,
      medicaments: selectedMedicines,
      total: selectedMedicines.reduce((sum, medicine) => sum + medicine.prixUnitaire * medicine.quantite, 0),
      statut: 'attente',
      historique: [{ statut: 'attente', date: now }],
      codeRetrait: makeCode(),
      delaiRetrait: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
      motifRefus: null,
      creeLe: now,
    }
    reservations.value.unshift(reservation)
    pendingConfirmationId.value = reservation.id
    return reservation
  }

  function cancelReservation(id) {
    const reservation = getReservationById(id)
    if (!reservation || !['attente', 'acceptee'].includes(reservation.statut)) return false
    reservation.statut = 'annulee'
    reservation.historique.push({ statut: 'annulee', date: new Date().toISOString() })
    return true
  }

  function simulatePharmacyResponse(id) {
    const reservation = getReservationById(id)
    if (!reservation) return false
    const now = new Date().toISOString()
    if (reservation.statut === 'attente') {
      reservation.statut = 'acceptee'
      reservation.historique.push({ statut: 'acceptee', date: now })
      return true
    }
    if (reservation.statut === 'acceptee') {
      reservation.statut = 'prete'
      reservation.historique.push({ statut: 'prete', date: now })
      return true
    }
    return false
  }

  return { reservations, pendingConfirmationId, readyCount, getReservationById, createReservation, cancelReservation, simulatePharmacyResponse }
})
