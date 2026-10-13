import { pharmaciesMock } from '../mocks/pharmacyDetailMock'
import { useReservationsStore } from '../stores/reservationsStore'

const activeStatuses = ['attente', 'acceptee', 'prete']
const finishedStatuses = ['recuperee', 'annulee', 'refusee', 'expiree']

function wait(milliseconds = 180) {
  return new Promise((resolve) => window.setTimeout(resolve, milliseconds))
}

export async function getReservations(filtre = 'toutes', store = useReservationsStore()) {
  await wait()
  let filtered = [...store.reservations]
  if (filtre === 'en-cours') filtered = filtered.filter((reservation) => activeStatuses.includes(reservation.statut))
  if (filtre === 'terminees') filtered = filtered.filter((reservation) => finishedStatuses.includes(reservation.statut))
  return filtered.map((reservation) => ({
    ...reservation,
    pharmacie: pharmaciesMock.find((pharmacy) => pharmacy.id === reservation.pharmacieId) ?? null,
  }))
}

export async function getReservationParId(id, store = useReservationsStore()) {
  await wait()
  const reservation = store.getReservationById(id)
  if (!reservation) return null
  const pharmacie = pharmaciesMock.find((item) => item.id === reservation.pharmacieId) ?? null
  return { ...reservation, pharmacie }
}

export function creerReservation(details, store = useReservationsStore()) {
  return store.createReservation(details)
}

export function annulerReservation(id, store = useReservationsStore()) {
  return store.cancelReservation(id)
}

export function simulerReponsePharmacie(id, store = useReservationsStore()) {
  return store.simulatePharmacyResponse(id)
}
