<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { annulerReservation, getReservationParId, simulerReponsePharmacie } from '../services/reservationsService'
import { statutReservation } from '../utils/statutReservation'
import { formatFcfa } from '../utils/formatFcfa'

const route = useRoute()
const router = useRouter()
const state = ref('loading')
const errorMessage = ref('')
const reservation = ref(null)
const showCancelDialog = ref(false)
const copied = ref(false)
const isDemo = import.meta.env.DEV
const statusInfo = computed(() => statutReservation(reservation.value))
const canPickup = computed(() => ['acceptee', 'prete'].includes(reservation.value?.statut))
const isCancelable = computed(() => ['attente', 'acceptee'].includes(reservation.value?.statut))
const isTerminal = computed(() => ['recuperee', 'annulee', 'refusee', 'expiree'].includes(reservation.value?.statut))
const timeline = computed(() => {
  if (!reservation.value) return []
  const history = reservation.value.historique
  const ordinary = [
    { id: 'attente', label: 'Demande envoyée' },
    { id: 'acceptee', label: 'Acceptée par la pharmacie' },
    { id: 'prete', label: 'Prête à récupérer' },
    { id: 'recuperee', label: 'Récupérée' },
  ]
  const special = ['annulee', 'refusee', 'expiree'].includes(reservation.value.statut)
  const acceptedBefore = history.some((entry) => entry.statut === 'acceptee')
  const readyBefore = history.some((entry) => entry.statut === 'prete')
  const ordinarySteps = special ? ordinary.slice(0, readyBefore ? 3 : acceptedBefore ? 2 : 1) : ordinary
  const output = ordinarySteps.map((step) => ({ ...step, date: history.find((entry) => entry.statut === step.id)?.date ?? null }))
  if (special) {
    const labels = { annulee: 'Annulée', refusee: 'Refusée par la pharmacie', expiree: 'Expirée' }
    output.push({ id: reservation.value.statut, label: labels[reservation.value.statut], date: history.at(-1)?.date ?? null })
  }
  return output
})

function formatDateTime(value) {
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' }).format(new Date(value))
}

async function loadReservation() {
  state.value = 'loading'
  errorMessage.value = ''
  reservation.value = null
  try {
    if (route.params.id === 'erreur') throw new Error('Le suivi est temporairement indisponible.')
    reservation.value = await getReservationParId(String(route.params.id))
    state.value = reservation.value ? 'ready' : 'not-found'
  } catch (error) {
    errorMessage.value = error.message || 'Le suivi est temporairement indisponible.'
    state.value = 'error'
  }
}

async function copyText(text, field) {
  try {
    await navigator.clipboard.writeText(text)
    copied.value = field
    window.setTimeout(() => { copied.value = false }, 1600)
  } catch {
    errorMessage.value = 'La copie automatique n’est pas disponible sur cet appareil.'
  }
}

async function confirmCancellation() {
  try {
    reservation.value = await annulerReservation(reservation.value.id)
    showCancelDialog.value = false
  } catch (error) {
    showCancelDialog.value = false
    errorMessage.value = error.message
  }
}

// Développement uniquement : fait avancer le statut comme le ferait la pharmacie
async function simulateResponse() {
  try {
    reservation.value = await simulerReponsePharmacie(reservation.value.id)
  } catch (error) {
    errorMessage.value = error.message
  }
}

function bookAgain() {
  router.push({ name: 'pharmacie-detail', params: { id: reservation.value.pharmacieId }, query: { rebook: reservation.value.id } })
}

watch(() => route.params.id, loadReservation, { immediate: true })
</script>

<template>
  <main class="page reservation-detail-page"><div class="page__content">
    <section v-if="state === 'loading'" class="detail-skeleton"><span v-for="item in 6" :key="item" class="surface"></span></section>
    <section v-else-if="state === 'error'" class="surface state-panel" role="alert"><h1>Impossible de charger cette réservation</h1><p>{{ errorMessage }}</p><button class="primary-button" type="button" @click="loadReservation">Réessayer</button></section>
    <section v-else-if="state === 'not-found'" class="surface state-panel"><h1>Réservation introuvable</h1><p>Cette réservation n’existe pas ou n’est plus disponible.</p><button class="primary-button" type="button" @click="router.push({ name: 'reservations' })">Retour aux réservations</button></section>

    <template v-else-if="reservation">
      <p v-if="errorMessage" class="inline-alert" role="alert">{{ errorMessage }}</p>
      <header class="detail-header"><button class="back-button" type="button" aria-label="Retour aux réservations" @click="router.push({ name: 'reservations' })">‹</button><div><h1>{{ reservation.pharmacie?.name }}</h1><p>{{ formatDateTime(reservation.creeLe) }}</p></div><span class="status-badge" :class="`status-badge--${statusInfo.tone}`">{{ statusInfo.label }}</span></header>

      <section class="surface timeline-section"><h2>Suivi de la réservation</h2><ol class="timeline"><li v-for="(step, index) in timeline" :key="`${step.id}-${index}`" :class="{ 'timeline-step--complete': step.date, 'timeline-step--current': reservation.statut === step.id }"><span class="timeline-marker">{{ step.date ? '✓' : '' }}</span><div><strong>{{ step.label }}</strong><small v-if="step.date">{{ formatDateTime(step.date) }}</small><small v-else>À venir</small><p v-if="step.id === 'refusee' && reservation.motifRefus">{{ reservation.motifRefus }}</p></div></li></ol></section>

      <section v-if="canPickup" class="surface pickup-section"><h2>Retrait</h2><p>À récupérer avant le {{ formatDateTime(reservation.delaiRetrait) }}.</p><div class="pickup-code"><strong>{{ reservation.codeRetrait }}</strong><button type="button" @click="copyText(reservation.codeRetrait, 'code')">{{ copied === 'code' ? 'Copié' : 'Copier' }}</button></div><small>Présentez ce code à la pharmacie.</small></section>

      <section class="surface pharmacy-section"><h2>Pharmacie</h2><strong>{{ reservation.pharmacie.name }}</strong><p>{{ reservation.pharmacie.address }}</p><p>{{ reservation.pharmacie.quartier }} · {{ reservation.pharmacie.repere }}</p><p>Horaires du jour : {{ reservation.pharmacie.hoursToday }}</p><div class="pharmacy-actions"><a :href="`tel:${reservation.pharmacie.telephone}`">Appeler</a><button type="button" @click="copyText(`${reservation.pharmacie.address}, ${reservation.pharmacie.quartier}`, 'address')">{{ copied === 'address' ? 'Adresse copiée' : 'Copier l’adresse' }}</button></div></section>

      <section class="surface medicines-section"><h2>Médicaments réservés</h2><div v-for="medicine in reservation.medicaments" :key="`${medicine.nom}-${medicine.dosage}`" class="medicine-line"><span><strong>{{ medicine.nom }} {{ medicine.dosage }}</strong><small>{{ medicine.quantite }} unité{{ medicine.quantite === 1 ? '' : 's' }} · {{ formatFcfa(medicine.prixUnitaire) }} l’unité</small></span><strong>{{ formatFcfa(medicine.prixUnitaire * medicine.quantite) }}</strong></div><div class="total-line"><strong>Total</strong><strong>{{ formatFcfa(reservation.total) }}</strong></div></section>

      <RouterLink v-if="reservation.ordonnanceId" class="prescription-link" :to="{ name: 'profile-ordonnance-detail', params: { id: reservation.ordonnanceId } }">Voir l’ordonnance</RouterLink>
      <button v-if="isCancelable" class="cancel-button" type="button" @click="showCancelDialog = true">Annuler la réservation</button>
      <button v-if="isTerminal" class="primary-button" type="button" @click="bookAgain">Réserver à nouveau</button>
      <button v-if="isDemo && ['attente', 'acceptee'].includes(reservation.statut)" class="demo-button" type="button" @click="simulateResponse">Simuler la réponse de la pharmacie</button>
    </template>

    <div v-if="showCancelDialog" class="dialog-backdrop" role="presentation" @click.self="showCancelDialog = false"><section class="cancel-dialog" role="dialog" aria-modal="true" aria-labelledby="cancel-title"><h2 id="cancel-title">Annuler cette réservation ?</h2><div><button class="primary-button" type="button" @click="confirmCancellation">Oui, annuler</button><button class="secondary-button" type="button" @click="showCancelDialog = false">Non, garder</button></div></section></div>
  </div><BottomNav /></main>
</template>

<style scoped>
.inline-alert { margin: 0 0 12px; padding: 10px 12px; border-radius: var(--radius-sm); background: #fdecea; color: #8a1f17; font-size: 13px; font-weight: 700; }
.reservation-detail-page {
  text-align: left;
}

.detail-header {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr);
  align-items: center;
  gap: 10px;
  margin-bottom: 16px;
}

.detail-header > div {
  min-width: 0;
}

.detail-header h1 {
  margin: 0;
  color: var(--color-primary);
  font-size: 19px;
  line-height: 1.25;
}

.detail-header p {
  margin-top: 4px;
  color: var(--color-text-muted);
  font-size: 11px;
}

.back-button {
  width: 44px;
  height: 44px;
  border: 1px solid var(--color-border);
  border-radius: 12px;
  background: var(--color-surface);
  color: var(--color-primary);
  font-size: 28px;
  cursor: pointer;
}

.detail-header .status-badge {
  grid-column: 2;
  justify-self: start;
}

.status-badge {
  display: inline-flex;
  min-height: 26px;
  align-items: center;
  padding: 4px 9px;
  border-radius: var(--radius-full);
  font-size: 10px;
  font-weight: 800;
}

.status-badge--pending {
  background: color-mix(in srgb, var(--color-accent) 26%, var(--color-bg));
  color: #593600;
}

.status-badge--accepted {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.status-badge--ready {
  background: var(--color-primary);
  color: #fff;
}

.status-badge--collected,
.status-badge--inactive {
  background: color-mix(in srgb, var(--color-text-muted) 18%, var(--color-bg));
  color: var(--color-text);
}

.timeline-section,
.pickup-section,
.pharmacy-section,
.medicines-section {
  margin-bottom: 12px;
  padding: 16px;
}

.timeline-section h2,
.pickup-section h2,
.pharmacy-section h2,
.medicines-section h2 {
  margin: 0 0 13px;
  color: var(--color-text);
  font-size: 15px;
}

.timeline {
  display: grid;
  gap: 0;
  margin: 0;
  padding: 0;
  list-style: none;
}

.timeline li {
  position: relative;
  display: grid;
  grid-template-columns: 24px minmax(0, 1fr);
  gap: 10px;
  min-height: 61px;
  color: var(--color-text-muted);
}

.timeline li:not(:last-child)::after {
  position: absolute;
  top: 23px;
  bottom: -2px;
  left: 10px;
  width: 2px;
  background: var(--color-border);
  content: '';
}

.timeline-marker {
  z-index: 1;
  display: grid;
  width: 22px;
  height: 22px;
  place-items: center;
  border: 2px solid var(--color-border);
  border-radius: 50%;
  background: var(--color-surface);
  color: #fff;
  font-size: 11px;
}

.timeline-step--complete .timeline-marker,
.timeline-step--current .timeline-marker {
  border-color: var(--color-primary);
  background: var(--color-primary);
}

.timeline-step--current strong {
  color: var(--color-primary);
}

.timeline li > div {
  display: grid;
  align-content: start;
  gap: 4px;
  padding-bottom: 12px;
}

.timeline strong {
  color: var(--color-text);
  font-size: 12px;
}

.timeline small,
.timeline p {
  color: var(--color-text-muted);
  font-size: 10px;
}

.timeline p {
  margin: 0;
}

.pickup-section > p,
.pharmacy-section > p {
  margin: 5px 0;
  color: var(--color-text-muted);
  font-size: 12px;
  line-height: 1.45;
}

.pharmacy-section > strong {
  font-size: 14px;
}

.pickup-code {
  display: flex;
  min-height: 64px;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin: 10px 0;
  padding: 10px 14px;
  border: 1px dashed var(--color-primary);
  border-radius: var(--radius-sm);
  background: var(--color-primary-light);
}

.pickup-code strong {
  color: var(--color-primary);
  font-size: 25px;
  letter-spacing: 2px;
}

.pickup-code button,
.pharmacy-actions button,
.pharmacy-actions a {
  display: inline-flex;
  min-height: 44px;
  align-items: center;
  justify-content: center;
  padding: 8px 12px;
  border: 1px solid var(--color-primary);
  border-radius: var(--radius-sm);
  background: var(--color-surface);
  color: var(--color-primary);
  font: inherit;
  font-size: 11px;
  font-weight: 800;
  text-decoration: none;
  cursor: pointer;
}

.pickup-section > small {
  color: var(--color-text-muted);
  font-size: 11px;
}

.pharmacy-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.medicine-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 11px 0;
  border-top: 1px solid var(--color-border);
}

.medicine-line > span {
  display: grid;
  gap: 4px;
}

.medicine-line strong {
  color: var(--color-text);
  font-size: 12px;
}

.medicine-line small {
  color: var(--color-text-muted);
  font-size: 10px;
}

.total-line {
  display: flex;
  justify-content: space-between;
  padding-top: 12px;
  border-top: 1px solid var(--color-border);
}

.prescription-link {
  display: grid;
  min-height: 44px;
  align-items: center;
  color: var(--color-primary);
  font-size: 12px;
  font-weight: 800;
  text-decoration: underline;
}

.primary-button,
.secondary-button,
.cancel-button,
.demo-button {
  width: 100%;
  min-height: 48px;
  margin-top: 8px;
  padding: 11px 14px;
  border-radius: var(--radius-sm);
  font: inherit;
  font-size: 13px;
  font-weight: 800;
  cursor: pointer;
}

.primary-button {
  border: 0;
  background: var(--color-primary);
  color: #fff;
}

.secondary-button {
  border: 1px solid var(--color-primary);
  background: var(--color-surface);
  color: var(--color-primary);
}

.cancel-button {
  border: 1px solid var(--color-danger);
  background: var(--color-surface);
  color: var(--color-danger);
}

.demo-button {
  border: 1px dashed var(--color-border);
  background: transparent;
  color: var(--color-text-muted);
  font-size: 11px;
}

.state-panel {
  display: grid;
  gap: 12px;
  padding: 18px;
}

.state-panel h1 {
  margin: 0;
  color: var(--color-primary);
  font-size: 19px;
}

.state-panel p {
  color: var(--color-text-muted);
  font-size: 13px;
}

.detail-skeleton {
  display: grid;
  gap: 10px;
}

.detail-skeleton span {
  height: 58px;
  background: color-mix(in srgb, var(--color-border) 30%, var(--color-surface));
}

.dialog-backdrop {
  position: fixed;
  z-index: 40;
  inset: 0;
  display: grid;
  place-items: center;
  padding: 20px;
  background: rgb(0 0 0 / 45%);
}

.cancel-dialog {
  display: grid;
  width: min(100%, 380px);
  gap: 18px;
  padding: 20px;
  border-radius: var(--radius-md);
  background: var(--color-surface);
}

.cancel-dialog h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 19px;
}

.cancel-dialog > div {
  display: grid;
  gap: 10px;
}
</style>
