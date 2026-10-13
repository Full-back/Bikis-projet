<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'
import { useReservationsStore } from '../stores/reservationsStore'
import { formatFcfa } from '../utils/formatFcfa'

const router = useRouter()
const ordonnance = useOrdonnanceStore()
const reservations = useReservationsStore()
const pharmacy = computed(() => ordonnance.selectedPharmacy)
const medicines = computed(() => ordonnance.availableMedicines)
const reservation = computed(() => reservations.getReservationById(String(router.currentRoute.value.query.reservationId ?? reservations.pendingConfirmationId ?? '')))
const totalPrice = computed(() => reservation.value ? formatFcfa(reservation.value.total) : ordonnance.formattedTotalPrice)
</script>

<template>
  <main class="page"><div class="page__content"><div class="view-heading"><h1>Demande de réservation</h1><p>Voici le récapitulatif de votre sélection.</p></div><section v-if="pharmacy" class="surface summary"><div><span>Pharmacie</span><strong>{{ pharmacy.name }}</strong></div><div><span>Médicaments retenus</span><ul v-if="medicines.length"><li v-for="medicine in medicines" :key="medicine.id">{{ medicine.name }} {{ medicine.dosage }} · {{ medicine.quantity }} boîte(s)</li></ul><strong v-else>Aucun médicament sélectionné</strong></div><div><span>Total estimé</span><strong>{{ totalPrice }}</strong></div><p>Prix indicatifs, confirmés par la pharmacie.</p></section><section v-else class="surface summary"><strong>Aucune réservation à récapituler.</strong><p>Choisissez une pharmacie pour consulter les disponibilités.</p></section><button v-if="reservation" class="primary-action" type="button" @click="router.push({ name: 'reservation-detail', params: { id: reservation.id } })">Suivre ma réservation</button><button class="secondary-action" type="button" @click="router.push({ name: 'home' })">Retour à l'accueil</button></div><BottomNav /></main>
</template>

<style scoped>
.summary { display: grid; gap: 16px; padding: 20px; }.summary div { display: grid; gap: 5px; }.summary span { color: var(--color-text-muted); font-size: 12px; }.summary strong { font-size: 14px; }.summary ul { display: grid; gap: 7px; margin: 0; padding-left: 18px; font-size: 13px; }.summary > p { color: var(--color-text-muted); font-size: 12px; }.primary-action, .secondary-action { width: 100%; min-height: 48px; margin-top: 12px; padding: 14px; border-radius: var(--radius-sm); font-weight: 800; cursor: pointer; }.primary-action { border: 0; background: var(--color-primary); color: white; }.secondary-action { border: 1px solid var(--color-primary); background: var(--color-surface); color: var(--color-primary); }
</style>
