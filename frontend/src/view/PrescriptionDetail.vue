<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { changerStatutOrdonnance, getOrdonnanceParId, relancerRecherche, supprimerOrdonnance } from '../services/ordonnancesService'
import { getReservationParId } from '../services/reservationsService'
import { statutReservation } from '../utils/statutReservation'

const route = useRoute()
const router = useRouter()
const ordonnance = ref(null)
const linkedReservations = ref([])
const loading = ref(true)
const error = ref(false)
const imageFailed = ref(false)
const isImageOpen = ref(false)
const isConfirmingDelete = ref(false)

const dateLabel = computed(() => ordonnance.value
  ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' }).format(new Date(ordonnance.value.creeLe))
  : '')
const statusLabel = computed(() => ordonnance.value?.statut === 'terminee' ? 'Terminée' : 'En cours')
const actionLabel = computed(() => ordonnance.value?.statut === 'terminee' ? 'Recommander ces médicaments' : 'Relancer la recherche en pharmacie')
const imageSource = computed(() => ordonnance.value?.imageUrl && !imageFailed.value ? ordonnance.value.imageUrl : '')

async function loadOrdonnance() {
  loading.value = true
  error.value = false
  imageFailed.value = false
  try {
    ordonnance.value = await getOrdonnanceParId(String(route.params.id))
    linkedReservations.value = ordonnance.value
      ? (await Promise.all((ordonnance.value.reservationsIds ?? []).map((id) => getReservationParId(id))))
        .filter(Boolean)
        .map((reservation) => ({ ...reservation, statusInfo: statutReservation(reservation) }))
      : []
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}

async function searchAgain() {
  const search = await relancerRecherche(ordonnance.value.id)
  if (search) router.push({ name: 'recherche-resultats', query: { q: search.query } })
}

const actionError = ref('')
const isUpdating = ref(false)

async function confirmDelete() {
  actionError.value = ''
  try {
    await supprimerOrdonnance(ordonnance.value.id)
    isConfirmingDelete.value = false
    router.push({ name: 'profile-ordonnances' })
  } catch (err) {
    isConfirmingDelete.value = false
    actionError.value = err.message
  }
}

async function toggleStatus() {
  actionError.value = ''
  isUpdating.value = true
  try {
    const statut = ordonnance.value.statut === 'terminee' ? 'en_cours' : 'terminee'
    ordonnance.value = { ...ordonnance.value, ...(await changerStatutOrdonnance(ordonnance.value.id, statut)) }
  } catch (err) {
    actionError.value = err.message
  } finally {
    isUpdating.value = false
  }
}

watch(() => route.params.id, loadOrdonnance)
onMounted(loadOrdonnance)
</script>

<template>
  <main class="page prescription-detail-page">
    <div class="page__content prescription-detail-content">
      <template v-if="loading">
        <header class="detail-heading"><span class="skeleton back-skeleton"></span><div class="heading-copy"><span class="skeleton title-skeleton"></span><span class="skeleton text-skeleton"></span><span class="skeleton badge-skeleton"></span></div></header>
        <section class="surface preview-card"><span class="skeleton image-skeleton"></span><span class="skeleton button-skeleton"></span></section>
        <section class="surface medicines-card"><span class="skeleton text-skeleton"></span><span class="skeleton medicine-skeleton"></span><span class="skeleton medicine-skeleton"></span></section>
      </template>

      <section v-else-if="error" class="surface state-panel" role="alert">
        <h1>Impossible de charger cette ordonnance</h1>
        <button class="primary-button" type="button" @click="loadOrdonnance">Réessayer</button>
      </section>

      <section v-else-if="!ordonnance" class="surface state-panel">
        <h1>Ordonnance introuvable</h1>
        <button class="text-action" type="button" @click="router.push({ name: 'profile-ordonnances' })">Retour à mes ordonnances</button>
      </section>

      <template v-else>
        <header class="detail-heading">
          <button class="back-button" type="button" aria-label="Retour à mes ordonnances" @click="router.push({ name: 'profile-ordonnances' })"><span aria-hidden="true">‹</span><span>Mes ordonnances</span></button>
          <div class="heading-copy">
            <h1>Ordonnance du {{ dateLabel }}</h1>
            <p>{{ ordonnance.medecin }}</p>
            <span class="prescription-status">{{ statusLabel }}</span>
          </div>
        </header>

        <section v-if="imageSource" class="surface preview-card" aria-label="Aperçu de l’ordonnance">
          <button class="document-preview" type="button" :aria-label="imageSource ? 'Voir l’image en grand' : 'Aperçu illustré de l’ordonnance'" @click="imageSource && (isImageOpen = true)">
            <img v-if="imageSource" :src="imageSource" alt="Aperçu de l’ordonnance" @error="imageFailed = true" />
            <span v-else class="rx-illustration" aria-hidden="true"><strong>Rx</strong><i></i><i></i><i></i></span>
          </button>
          <button v-if="imageSource" class="text-action enlarge-action" type="button" @click="isImageOpen = true">Voir en grand</button>
          <span v-else class="preview-label">Aperçu de l’ordonnance</span>
          <small>Votre image reste sur cet appareil.</small>
        </section>

        <section class="surface medicines-card">
          <h2>Médicaments prescrits</h2>
          <div v-for="(medicine, index) in ordonnance.medicaments" :key="`${medicine.nom}-${index}`" class="medicine-row">
            <div class="medicine-copy">
              <strong>{{ medicine.nom }} <span>{{ medicine.dosage }}</span></strong>
              <small v-if="medicine.posologie">{{ medicine.posologie }}</small>
              <button class="text-action reminder-action" type="button" @click="router.push({ name: 'reminder', query: { medicament: [medicine.nom, medicine.dosage].filter(Boolean).join(' ') } })">+ Rappel de prise</button>
            </div>
            <span class="quantity">{{ medicine.quantite ?? 1 }} boîte{{ (medicine.quantite ?? 1) > 1 ? 's' : '' }}</span>
          </div>
        </section>

        <section v-if="linkedReservations.length" class="surface reservations-card">
          <h2>Réservations liées</h2>
          <RouterLink v-for="reservation in linkedReservations" :key="reservation.id" class="linked-reservation" :to="{ name: 'reservation-detail', params: { id: reservation.id } }">
            <span class="reservation-pharmacy">{{ reservation.pharmacie?.name ?? 'Pharmacie' }}</span>
            <span class="status-badge" :class="`status-badge--${reservation.statusInfo.tone}`">{{ reservation.statusInfo.label }}</span>
            <b aria-hidden="true">›</b>
          </RouterLink>
        </section>

        <div class="actions">
          <p v-if="actionError" class="action-error" role="alert">{{ actionError }}</p>
          <button class="primary-button" type="button" @click="searchAgain">{{ actionLabel }}</button>
          <button class="secondary-button" type="button" :disabled="isUpdating" @click="toggleStatus">
            {{ ordonnance.statut === 'terminee' ? 'Remettre en cours' : 'Marquer comme terminée' }}
          </button>
          <button class="text-action delete-action" type="button" @click="isConfirmingDelete = true">Supprimer l’ordonnance</button>
        </div>
      </template>
    </div>
    <BottomNav />

    <div v-if="isImageOpen && imageSource" class="image-modal" role="dialog" aria-modal="true" aria-label="Image de l’ordonnance" @click.self="isImageOpen = false">
      <button class="modal-close" type="button" aria-label="Fermer l’image" @click="isImageOpen = false">×</button>
      <img :src="imageSource" alt="Ordonnance en plein écran" @error="imageFailed = true; isImageOpen = false" />
    </div>

    <div v-if="isConfirmingDelete" class="confirm-backdrop" role="presentation" @click.self="isConfirmingDelete = false">
      <section class="confirm-dialog surface" role="alertdialog" aria-modal="true" aria-labelledby="delete-title">
        <h2 id="delete-title">Supprimer cette ordonnance ?</h2>
        <div class="confirm-actions"><button class="primary-button" type="button" @click="confirmDelete">Oui, supprimer</button><button class="secondary-button" type="button" @click="isConfirmingDelete = false">Non, garder</button></div>
      </section>
    </div>
  </main>
</template>

<style scoped>
.prescription-detail-page { --color-text-muted: #66716B; }
.prescription-detail-content { display: grid; gap: 16px; text-align: left; }
.detail-heading { display: grid; min-width: 0; grid-template-columns: minmax(0, 1fr); align-items: start; gap: 8px; }
.back-button { display: inline-flex; width: fit-content; min-width: 44px; min-height: 44px; align-items: center; gap: 4px; padding: 0 4px; border: 0; border-radius: var(--radius-sm); background: transparent; color: var(--color-primary); font: inherit; font-size: .9375rem; font-weight: 600; line-height: 1.4; cursor: pointer; }.back-button span:first-child { font-size: 1.5rem; line-height: 1; }
.heading-copy { grid-column: 1; grid-row: 2; min-width: 0; text-align: center; }.heading-copy h1 { margin: 0 0 4px; color: var(--color-text); font-family: var(--font-base); font-size: 1.375rem; font-weight: 700; letter-spacing: 0; line-height: 1.25; overflow-wrap: anywhere; }.heading-copy p { margin: 0; color: var(--color-text-muted); font-size: .9375rem; line-height: 1.4; overflow-wrap: anywhere; }
.prescription-status { display: inline-flex; min-height: 28px; align-items: center; justify-content: center; margin-top: 8px; padding: 4px 10px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: .8125rem; font-weight: 600; line-height: 1.3; }
.preview-card, .medicines-card, .reservations-card { display: grid; gap: 12px; padding: 16px; }.preview-card { justify-items: center; text-align: center; }.document-preview { display: grid; width: min(100%, 220px); height: 150px; place-items: center; overflow: hidden; padding: 8px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-bg); cursor: zoom-in; }.document-preview img { width: 100%; height: 100%; object-fit: contain; }.rx-illustration { display: grid; width: 96px; height: 116px; align-content: center; gap: 9px; padding: 12px; border: 1px solid var(--color-border); border-radius: 6px; background: var(--color-surface); box-shadow: 0 4px 12px rgb(31 92 76 / 10%); }.rx-illustration strong { color: var(--color-primary); font-size: 1.625rem; line-height: 1; text-align: left; }.rx-illustration i { width: 100%; height: 4px; border-radius: 4px; background: var(--color-border); }.text-action { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; padding: 8px; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: .8125rem; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }.preview-card small { color: var(--color-text-muted); font-size: .8125rem; }.preview-label { color: var(--color-text); font-size: .8125rem; font-weight: 600; }
.medicines-card, .reservations-card { margin-top: 8px; gap: 0; }.medicines-card h2, .reservations-card h2 { margin: 0 0 8px; color: var(--color-text); font-size: 1.0625rem; font-weight: 600; line-height: 1.3; }.medicine-row { display: flex; min-width: 0; min-height: 60px; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 0; border-top: 1px solid var(--color-border); text-align: left; }.medicine-copy { display: grid; min-width: 0; gap: 4px; }.medicine-copy strong { color: var(--color-text); font-size: 1rem; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }.medicine-copy strong span { display: block; color: var(--color-text-muted); font-size: .875rem; font-weight: 400; line-height: 1.4; }.medicine-copy small { color: var(--color-text-muted); font-size: .8125rem; line-height: 1.4; overflow-wrap: anywhere; }.quantity { flex: 0 0 auto; color: var(--color-text); font-size: .875rem; font-weight: 600; white-space: nowrap; }
.linked-reservation { display: grid; min-height: 56px; grid-template-columns: minmax(0, 1fr) auto 20px; align-items: center; gap: 8px; padding: 12px 0; border-top: 1px solid var(--color-border); color: var(--color-text); text-decoration: none; }.reservation-pharmacy { min-width: 0; color: var(--color-text); font-size: 1rem; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }.status-badge { display: inline-flex; min-height: 28px; align-items: center; padding: 4px 10px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: .8125rem; font-weight: 600; line-height: 1.3; text-align: center; }.status-badge--pending { background: color-mix(in srgb, var(--color-accent) 22%, var(--color-bg)); color: var(--color-text); }.status-badge--inactive, .status-badge--collected { background: color-mix(in srgb, var(--color-text-muted) 15%, var(--color-bg)); color: var(--color-text); }.linked-reservation b { color: var(--color-primary); font-size: 1.25rem; }
.actions { display: grid; gap: 8px; }.action-error { margin: 0; color: var(--color-danger); font-size: .875rem; font-weight: 600; text-align: center; }.reminder-action { justify-self: start; min-height: 32px; padding: 0; text-decoration: none; }.secondary-button:disabled { opacity: .6; cursor: wait; }.primary-button, .secondary-button { display: grid; box-sizing: border-box; width: 100%; min-height: 52px; place-items: center; padding: 12px 16px; border-radius: var(--radius-sm); font: inherit; font-size: 1rem; font-weight: 600; line-height: 1.35; text-align: center; cursor: pointer; }.primary-button { border: 0; background: var(--color-primary); color: #fff; }.secondary-button { border: 1px solid var(--color-primary); background: var(--color-surface); color: var(--color-primary); }.delete-action { justify-self: center; color: var(--color-danger); }
.state-panel { display: grid; min-height: 180px; align-content: center; justify-items: center; gap: 16px; padding: 24px 16px; text-align: center; }.state-panel h1 { margin: 0; color: var(--color-text); font-size: 1.125rem; line-height: 1.35; }.state-panel button { width: 100%; }
.skeleton { display: block; border-radius: 8px; background: linear-gradient(90deg, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 25%, var(--color-surface) 45%, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 65%); background-size: 240% 100%; animation: shimmer 1.2s ease-in-out infinite; }.back-skeleton { width: 44px; height: 44px; }.title-skeleton { width: min(90%, 260px); height: 24px; margin: 0 auto; }.text-skeleton { width: 58%; height: 14px; margin: 0 auto; }.badge-skeleton { width: 82px; height: 28px; margin: 0 auto; border-radius: var(--radius-full); }.image-skeleton { width: min(100%, 220px); height: 150px; }.button-skeleton { width: 120px; height: 28px; }.medicine-skeleton { height: 56px; }
.image-modal, .confirm-backdrop { position: fixed; z-index: 40; inset: 0; display: grid; place-items: center; padding: 16px; background: rgb(0 0 0 / 82%); }.image-modal img { max-width: 100%; max-height: calc(100svh - 32px); object-fit: contain; }.modal-close { position: absolute; top: max(16px, env(safe-area-inset-top)); right: 16px; width: 48px; height: 48px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-text); font-size: 28px; cursor: pointer; }.confirm-backdrop { z-index: 45; background: rgb(0 0 0 / 48%); }.confirm-dialog { display: grid; width: min(100%, 400px); gap: 16px; padding: 24px 16px; }.confirm-dialog h2 { margin: 0; color: var(--color-text); font-size: 1.125rem; text-align: center; }.confirm-actions { display: grid; gap: 8px; }
@keyframes shimmer { to { background-position: -200% 0; } }
@media (prefers-reduced-motion: reduce) { .skeleton { animation: none; } }
</style>
