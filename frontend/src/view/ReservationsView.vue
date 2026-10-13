<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { getReservations } from '../services/reservationsService'
import { statutReservation } from '../utils/statutReservation'
import { formatFcfa } from '../utils/formatFcfa'

const router = useRouter()
const activeFilter = ref('toutes')
const state = ref('loading')
const errorMessage = ref('')
const reservations = ref([])
const filters = [
  { id: 'toutes', label: 'Toutes' },
  { id: 'en-cours', label: 'En cours' },
  { id: 'terminees', label: 'Terminées' },
]
const filteredReservations = computed(() => [...reservations.value].sort((first, second) => (
  Number(second.statut === 'prete') - Number(first.statut === 'prete')
  || new Date(second.creeLe) - new Date(first.creeLe)
)))
const emptyText = computed(() => activeFilter.value === 'en-cours' ? 'Aucune réservation en cours' : activeFilter.value === 'terminees' ? 'Aucune réservation terminée' : 'Aucune réservation pour le moment')

async function loadReservations() {
  state.value = 'loading'
  errorMessage.value = ''
  try {
    reservations.value = await getReservations(activeFilter.value)
    state.value = 'ready'
  } catch (error) {
    errorMessage.value = error.message || 'Les réservations ne peuvent pas être chargées pour le moment.'
    state.value = 'error'
  }
}

function selectFilter(filter) {
  activeFilter.value = filter
  loadReservations()
}

function formatDate(value) {
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}

onMounted(loadReservations)
</script>

<template>
  <main class="page reservations-page"><div class="page__content">
    <div class="view-heading"><h1>Mes réservations</h1><p>Suivez vos réservations et leur retrait.</p></div>
    <div class="filters" role="group" aria-label="Filtrer les réservations"><button v-for="filter in filters" :key="filter.id" type="button" :class="{ active: activeFilter === filter.id }" :aria-pressed="activeFilter === filter.id" @click="selectFilter(filter.id)">{{ filter.label }}</button></div>

    <section v-if="state === 'loading'" class="reservation-list" aria-label="Chargement des réservations"><article v-for="item in 3" :key="item" class="surface reservation-skeleton"><span></span><span></span><span></span></article></section>
    <section v-else-if="state === 'error'" class="surface state-panel" role="alert"><strong>Impossible de charger les réservations</strong><p>{{ errorMessage }}</p><button class="primary-button" type="button" @click="loadReservations">Réessayer</button></section>
    <section v-else-if="!filteredReservations.length" class="surface empty-state"><strong>{{ emptyText }}</strong><RouterLink v-if="activeFilter === 'toutes'" class="primary-button" :to="{ name: 'recherche-resultats' }">Chercher un médicament</RouterLink></section>
    <section v-else class="reservation-list" aria-label="Mes réservations">
      <RouterLink v-for="reservation in filteredReservations" :key="reservation.id" class="surface reservation-card" :to="{ name: 'reservation-detail', params: { id: reservation.id } }">
        <span class="reservation-card__top"><strong>{{ reservation.pharmacie?.name ?? reservation.pharmacieName ?? 'Pharmacie' }}</strong><span class="status-badge" :class="`status-badge--${statutReservation(reservation).tone}`">{{ statutReservation(reservation).label }}</span></span>
        <span class="reservation-meta">{{ formatDate(reservation.creeLe) }} · {{ reservation.medicaments.length }} médicament{{ reservation.medicaments.length === 1 ? '' : 's' }}</span>
        <span class="reservation-card__bottom"><strong>{{ formatFcfa(reservation.total) }}</strong><b aria-hidden="true">›</b></span>
      </RouterLink>
    </section>
  </div><BottomNav /></main>
</template>

<style scoped>
.reservations-page { text-align: left; }
.reservations-page .view-heading { text-align: center; transform: translateY(-20px); }

.filters { display: flex; justify-content: center; gap: 8px; overflow-x: auto; margin: 4px 0 16px; }.filters button { flex: 0 0 auto; min-height: 44px; padding: 8px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }.filters button.active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }.reservation-list { display: grid; gap: 10px; }.reservation-card { display: grid; min-height: 116px; gap: 9px; padding: 14px; color: var(--color-text); text-decoration: none; }.reservation-card__top, .reservation-card__bottom { display: flex; align-items: center; justify-content: space-between; gap: 9px; }.reservation-card__top > strong { font-size: 13px; }.reservation-card__bottom > strong { color: var(--color-primary); font-size: 14px; }.reservation-card__bottom b { color: var(--color-text-muted); font-size: 21px; }.reservation-meta { color: var(--color-text-muted); font-size: 11px; }.status-badge { display: inline-flex; min-height: 26px; align-items: center; padding: 4px 8px; border-radius: var(--radius-full); font-size: 10px; font-weight: 800; white-space: nowrap; }.status-badge--pending { background: color-mix(in srgb, var(--color-accent) 26%, var(--color-bg)); color: #593600; }.status-badge--accepted { background: var(--color-primary-light); color: var(--color-primary); }.status-badge--ready { background: var(--color-primary); color: #fff; }.status-badge--collected { background: color-mix(in srgb, var(--color-text-muted) 18%, var(--color-bg)); color: var(--color-text); }.status-badge--inactive { background: color-mix(in srgb, var(--color-text-muted) 18%, var(--color-bg)); color: var(--color-text); }
.empty-state, .state-panel { display: grid; gap: 12px; padding: 20px; color: var(--color-text); font-size: 14px; }.empty-state > strong, .state-panel > strong { font-size: 15px; }.state-panel p { color: var(--color-text-muted); font-size: 13px; }.primary-button { display: grid; min-height: 48px; place-items: center; padding: 12px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 800; text-align: center; text-decoration: none; cursor: pointer; }.reservation-skeleton { display: grid; gap: 12px; padding: 16px; }.reservation-skeleton span { height: 14px; border-radius: 7px; background: color-mix(in srgb, var(--color-border) 45%, var(--color-bg)); }.reservation-skeleton span:first-child { width: 65%; }.reservation-skeleton span:nth-child(2) { width: 82%; }.reservation-skeleton span:last-child { width: 34%; }
</style>
