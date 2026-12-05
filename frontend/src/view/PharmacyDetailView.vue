<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import MedicamentLigne from '../components/MedicamentLigne.vue'
import RecapTotal from '../components/RecapTotal.vue'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'
import { creerReservation, getReservationParId } from '../services/reservationsService'
import { useReservationsStore } from '../stores/reservationsStore'
import { getPositionRapide } from '../services/pharmacieService'
import { useAuthStore } from '../stores/authStore'
import { horairesSemaine, prochaineOuverture } from '../utils/horaires'

const route = useRoute()
const router = useRouter()
const ordonnance = useOrdonnanceStore()
const reservationsStore = useReservationsStore()
const auth = useAuthStore()
const state = ref('loading')
const retryKey = ref(0)
const pharmacy = computed(() => ordonnance.selectedPharmacy)
const medicines = computed(() => ordonnance.medicinesForSelectedPharmacy)
const summaryText = computed(() => `${ordonnance.availableCount}/${ordonnance.totalCount} médicaments disponibles`)
const ouverture = computed(() => prochaineOuverture(pharmacy.value?.horaires))
const semaine = computed(() => horairesSemaine(pharmacy.value?.horaires))
const mapUrl = computed(() => {
  if (!pharmacy.value) return '#'
  return `https://www.google.com/maps/dir/?api=1&destination=${pharmacy.value.latitude},${pharmacy.value.longitude}`
})

async function loadPharmacy() {
  state.value = 'loading'

  try {
    // Vraies données depuis Laravel (GET /api/pharmacies/{slug})
    const position = await getPositionRapide()
    const found = await ordonnance.chargerPharmacie(String(route.params.id), position)
    if (!found) {
      state.value = 'not-found'
      return
    }
  } catch {
    state.value = 'error'
    return
  }

  ordonnance.selectedPharmacyId = route.params.id
  const rebookedReservation = route.query.rebook
    ? await getReservationParId(String(route.query.rebook), reservationsStore).catch(() => null)
    : null
  if (rebookedReservation) {
    ordonnance.selectedSearchMedicineId = null
    ordonnance.medicines.splice(0, ordonnance.medicines.length, ...rebookedReservation.medicaments.map((medicine, index) => {
      const pharmacyMedicine = ordonnance.selectedPharmacy.medicines.find((item) => item.name === medicine.nom && item.dosage === medicine.dosage)
      return { id: pharmacyMedicine?.id ?? `rebook-${index}`, name: medicine.nom, dosage: medicine.dosage, quantity: medicine.quantite }
    }))
  } else {
    ordonnance.selectedSearchMedicineId = String(route.query.medicamentId ?? '') || null
  }
  state.value = 'ready'
}

function retry() {
  retryKey.value += 1
}

function goToResults() {
  if (window.history.length > 1) router.back()
  else router.push({ name: 'recherche-resultats', query: { q: route.query.q ?? '' } })
}

const isReserving = ref(false)
const reserveError = ref('')

async function reserve() {
  if (isReserving.value) return // évite une double réservation en cas de double clic
  if (!auth.isAuthenticated) {
    // Réserver demande un compte : connexion puis retour sur cette fiche
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  isReserving.value = true
  reserveError.value = ''
  try {
    const created = await creerReservation({
      pharmacyId: pharmacy.value.id,
      medicines: ordonnance.availableMedicines,
      ordonnanceId: ordonnance.ordonnanceId,
    }, reservationsStore)
    router.push({ name: 'reservation-confirm', query: { reservationId: created.id } })
  } catch (error) {
    reserveError.value = error.message
    // Le stock a pu changer : on recharge la fiche pour afficher l'état réel
    ordonnance.chargerPharmacie(pharmacy.value.id).catch(() => {})
  } finally {
    isReserving.value = false
  }
}

watch(() => [route.params.id, retryKey.value], loadPharmacy, { immediate: true })
</script>

<template>
  <main class="page pharmacy-detail-page">
    <div class="page__content">
      <template v-if="state === 'loading'">
        <header class="detail-header detail-header--skeleton" aria-label="Chargement de la pharmacie">
          <span class="skeleton skeleton-back"></span><span class="skeleton skeleton-title"></span>
        </header>
        <div class="skeleton skeleton-status"></div>
        <div class="skeleton skeleton-tools"></div>
        <div class="skeleton skeleton-summary"></div>
        <div class="medicine-skeletons"><div v-for="item in 3" :key="item" class="surface medicine-skeleton"><span class="skeleton"></span><span class="skeleton"></span></div></div>
      </template>

      <section v-else-if="state === 'error'" class="state-message surface" role="alert">
        <h1>Impossible de charger cette pharmacie</h1>
        <p>Une erreur temporaire est survenue. Réessayez dans un instant.</p>
        <button class="action-button action-button--primary" type="button" @click="retry">Réessayer</button>
      </section>

      <section v-else-if="state === 'not-found'" class="state-message surface">
        <h1>Pharmacie introuvable</h1>
        <p>Cette pharmacie n’est pas disponible dans les résultats.</p>
        <button class="action-button action-button--primary" type="button" @click="goToResults">Retour aux résultats</button>
      </section>

      <template v-else-if="pharmacy">
        <header class="detail-header">
          <button class="back-button" type="button" aria-label="Retour aux résultats" @click="goToResults">‹</button>
          <div class="detail-title">
            <h1>{{ pharmacy.name }}</h1>
            <p>
              <template v-if="pharmacy.distanceKm != null">{{ pharmacy.distanceKm.toFixed(1) }} km de vous</template>
              <template v-else>{{ pharmacy.quartier || 'Brazzaville' }}</template>
              <span v-if="pharmacy.repere"> · {{ pharmacy.repere }}</span>
            </p>
            <span v-if="pharmacy.deGarde" class="garde-badge">De garde</span>
          </div>
        </header>

        <div class="pharmacy-status" :class="pharmacy.status === 'ouverte' ? 'pharmacy-status--open' : 'pharmacy-status--closed'">
          <span class="status-dot" aria-hidden="true"></span>
          <template v-if="pharmacy.status !== 'ouverte'">Fermée<template v-if="ouverture"> · ouvre {{ ouverture }}</template></template>
          <template v-else-if="pharmacy.deGarde">Ouverte · pharmacie de garde</template>
          <template v-else>Ouverte jusqu'à {{ pharmacy.closingTime }}</template>
        </div>

        <div class="contact-actions">
          <a class="contact-button" :href="mapUrl" target="_blank" rel="noopener noreferrer">Itinéraire</a>
          <a class="contact-button" :href="`tel:${pharmacy.telephone}`">Appeler</a>
        </div>

        <details v-if="semaine.length && !pharmacy.deGarde" class="horaires surface">
          <summary>Horaires de la semaine</summary>
          <ul>
            <li v-for="j in semaine" :key="j.jour" :class="{ 'is-today': j.aujourdhui, 'is-closed': !j.ouverture }">
              <span>{{ j.nom }}<template v-if="j.aujourdhui"> (aujourd’hui)</template></span><span>{{ j.texte }}</span>
            </li>
          </ul>
        </details>

        <div class="availability-summary" :class="ordonnance.summaryTone" role="status">{{ summaryText }}</div>

        <section class="medicine-list" aria-label="Disponibilité des médicaments">
          <MedicamentLigne v-for="medicine in medicines" :key="medicine.id" :medicine="medicine" />
        </section>

        <RecapTotal :total="ordonnance.totalPrice" :available-count="ordonnance.availableCount" :total-count="ordonnance.totalCount" />
        <p v-if="pharmacy.status === 'fermée'" class="opening-note">Réservation possible pour la prochaine ouverture<template v-if="ouverture">, {{ ouverture }}</template>.</p>
      </template>
    </div>

    <section v-if="state === 'ready' && pharmacy" class="sticky-reservation" :class="{ 'is-busy': isReserving }" aria-label="Réservation" :aria-busy="isReserving">
      <p v-if="reserveError" class="reserve-error" role="alert">{{ reserveError }}</p>
      <template v-if="ordonnance.availableCount === 0">
        <button class="action-button action-button--primary" type="button" disabled>Aucun médicament disponible ici</button>
      </template>
      <template v-else-if="pharmacy.status === 'fermée'">
        <button class="action-button action-button--primary" type="button" @click="reserve">Réserver pour l'ouverture<template v-if="ouverture"> · {{ ouverture }}</template></button>
      </template>
      <template v-else-if="ordonnance.availableCount === ordonnance.totalCount">
        <button class="action-button action-button--primary" type="button" @click="reserve">Réserver</button>
      </template>
      <template v-else>
        <button class="action-button action-button--primary" type="button" @click="reserve">Réserver les {{ ordonnance.availableCount }} médicaments disponibles</button>
        <RouterLink class="find-rest-button" :to="{ name: 'pharmacies' }">Chercher le reste ailleurs</RouterLink>
      </template>
    </section>

    <BottomNav />
  </main>
</template>

<style scoped>
.pharmacy-detail-page { text-align: left; }
.detail-header { display: flex; min-height: 54px; align-items: center; gap: 12px; margin-bottom: 14px; }
.back-button { flex: 0 0 44px; width: 44px; height: 44px; border: 1px solid var(--color-border); border-radius: 12px; background: var(--color-surface); color: var(--color-primary); font-size: 30px; line-height: 1; cursor: pointer; }
.detail-title { min-width: 0; }.detail-title h1 { margin: 0 0 3px; color: var(--color-primary); font-size: 21px; font-weight: 800; line-height: 1.2; }.detail-title p { color: var(--color-text-muted); font-size: 12px; }
.pharmacy-status { display: inline-flex; min-height: 32px; align-items: center; gap: 7px; padding: 6px 11px; border-radius: var(--radius-full); font-size: 12px; font-weight: 800; }
.pharmacy-status--open { background: var(--color-primary-light); color: var(--color-primary); }.pharmacy-status--closed { background: color-mix(in srgb, var(--color-text-muted) 14%, var(--color-bg)); color: var(--color-text); }.status-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
.horaires { margin: 0 0 16px; padding: 12px 14px; }
.horaires summary { color: var(--color-primary); font-size: 14px; font-weight: 800; cursor: pointer; }
.horaires ul { display: grid; gap: 0; margin: 10px 0 0; padding: 0; list-style: none; }
.horaires li { display: flex; justify-content: space-between; padding: 7px 0; border-top: 1px solid var(--color-border); font-size: 14px; }
.horaires li.is-today { color: var(--color-primary); font-weight: 800; }
.horaires li.is-closed span:last-child { color: var(--color-text-muted); }
.contact-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 12px 0 18px; }.contact-button { display: grid; min-height: 44px; place-items: center; border: 1px solid var(--color-primary); border-radius: var(--radius-sm); background: transparent; color: var(--color-primary); font-size: 13px; font-weight: 800; text-decoration: none; }
.availability-summary { margin-bottom: 12px; padding: 11px 14px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 800; }.availability-summary--complete { background: var(--color-primary-light); color: var(--color-primary); }.availability-summary--partial { background: color-mix(in srgb, var(--color-accent) 24%, var(--color-bg)); color: var(--color-text); }.availability-summary--none { background: color-mix(in srgb, var(--color-text-muted) 14%, var(--color-bg)); color: var(--color-text); }
.garde-badge { display: inline-block; margin-top: 5px; padding: 2px 8px; border-radius: var(--radius-full); background: var(--color-primary); color: #fff; font-size: 11px; font-weight: 800; }
.medicine-list { display: grid; gap: 9px; }.opening-note { margin: 12px 0 0; color: var(--color-text-muted); font-size: 12px; }
.sticky-reservation { position: fixed; z-index: 19; bottom: calc(94px + env(safe-area-inset-bottom, 0px)); left: 50%; display: grid; width: min(calc(100% - 24px), 720px); gap: 2px; padding: 8px; transform: translateX(-50%); border: 1px solid var(--color-border); border-radius: 14px; background: color-mix(in srgb, var(--color-bg) 95%, transparent); box-shadow: 0 8px 24px rgb(31 92 76 / 16%); backdrop-filter: blur(14px); }
.action-button { display: grid; min-height: 48px; place-items: center; padding: 10px 14px; border-radius: var(--radius-sm); font: inherit; font-size: 13px; font-weight: 800; text-align: center; cursor: pointer; }.action-button--primary { border: 0; background: var(--color-primary); color: #fff; }.action-button--primary:disabled { background: #77867e; cursor: not-allowed; }
.reserve-error { margin: 0 0 6px; padding: 8px 10px; border-radius: var(--radius-sm); background: #fdecea; color: #8a1f17; font-size: 12px; font-weight: 700; }
.sticky-reservation.is-busy .action-button { opacity: .6; pointer-events: none; }
.find-rest-button { display: grid; min-height: 44px; place-items: center; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer; }
.state-message { display: grid; gap: 12px; padding: 22px; text-align: left; }.state-message h1 { margin: 0; color: var(--color-primary); font-size: 21px; }.state-message p { color: var(--color-text-muted); font-size: 13px; line-height: 1.5; }
.detail-header--skeleton { justify-content: flex-start; }.skeleton { display: block; overflow: hidden; border-radius: 8px; background: linear-gradient(90deg, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 25%, var(--color-surface) 45%, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 65%); background-size: 240% 100%; animation: skeleton-shimmer 1.2s ease-in-out infinite; }.skeleton-back { width: 44px; height: 44px; }.skeleton-title { width: min(60%, 230px); height: 20px; }.skeleton-status { width: 150px; height: 32px; margin: 0 0 12px; }.skeleton-tools { height: 44px; margin-bottom: 18px; }.skeleton-summary { height: 42px; margin-bottom: 12px; }.medicine-skeletons { display: grid; gap: 9px; }.medicine-skeleton { display: grid; gap: 10px; padding: 16px; }.medicine-skeleton .skeleton:first-child { width: 58%; height: 15px; }.medicine-skeleton .skeleton:last-child { width: 82%; height: 12px; }
@keyframes skeleton-shimmer { to { background-position: -200% 0; } }
@media (min-width: 768px) { .sticky-reservation { bottom: 102px; } }
</style>
