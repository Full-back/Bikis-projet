<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { useReservationsStore } from '../stores/reservationsStore'
import { getReservationParId } from '../services/reservationsService'
import { formatFcfa } from '../utils/formatFcfa'

const router = useRouter()
const reservations = useReservationsStore()
const loading = ref(false)
const reservationId = computed(() => String(router.currentRoute.value.query.reservationId ?? reservations.pendingConfirmationId ?? ''))
const reservation = computed(() => reservations.getReservationById(reservationId.value))

// Page rechargée : la réservation n'est plus en mémoire, on la redemande au serveur
onMounted(async () => {
  if (!reservation.value && reservationId.value) {
    loading.value = true
    await getReservationParId(reservationId.value, reservations).catch(() => null)
    loading.value = false
  }
})
</script>

<template>
  <main class="page">
    <div class="page__content">
      <div class="view-heading">
        <h1>Demande de réservation envoyée</h1>
        <p>La pharmacie va vérifier son stock et confirmer votre demande.</p>
      </div>

      <section v-if="loading" class="surface summary"><strong>Chargement…</strong></section>

      <section v-else-if="reservation" class="surface summary">
        <div><span>Pharmacie</span><strong>{{ reservation.pharmacie.name }}</strong></div>
        <div>
          <span>Médicaments réservés</span>
          <ul>
            <li v-for="medicine in reservation.medicaments" :key="medicine.nom">
              {{ medicine.nom }} {{ medicine.dosage }} · {{ medicine.quantite }} boîte(s) · {{ formatFcfa(medicine.prixUnitaire * medicine.quantite) }}
            </li>
          </ul>
        </div>
        <div><span>Total</span><strong>{{ formatFcfa(reservation.total) }}</strong></div>
        <div><span>Code de retrait</span><strong class="pickup-code">{{ reservation.codeRetrait }}</strong></div>
        <p>Vous serez prévenu dès que la pharmacie aura accepté. Le paiement se fera après sa confirmation.</p>
      </section>

      <section v-else class="surface summary">
        <strong>Aucune réservation à récapituler.</strong>
        <p>Choisissez une pharmacie pour consulter les disponibilités.</p>
      </section>

      <button v-if="reservation" class="primary-action" type="button" @click="router.push({ name: 'reservation-detail', params: { id: reservation.id } })">Suivre ma réservation</button>
      <button class="secondary-action" type="button" @click="router.push({ name: 'home' })">Retour à l'accueil</button>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.summary { display: grid; gap: 16px; padding: 20px; }.summary div { display: grid; gap: 5px; }.summary span { color: var(--color-text-muted); font-size: 12px; }.summary strong { font-size: 14px; }.summary ul { display: grid; gap: 7px; margin: 0; padding-left: 18px; font-size: 13px; }.summary > p { color: var(--color-text-muted); font-size: 12px; }.primary-action, .secondary-action { width: 100%; min-height: 48px; margin-top: 12px; padding: 14px; border-radius: var(--radius-sm); font-weight: 800; cursor: pointer; }.primary-action { border: 0; background: var(--color-primary); color: white; }.secondary-action { border: 1px solid var(--color-primary); background: var(--color-surface); color: var(--color-primary); }
.pickup-code { color: var(--color-primary); font-size: 22px !important; letter-spacing: 3px; }
</style>
