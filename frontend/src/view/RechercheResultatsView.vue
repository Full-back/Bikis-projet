<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import FiltresPastilles from '../components/FiltresPastilles.vue'
import PharmacieResultatCard from '../components/PharmacieResultatCard.vue'
import { getPharmaciesParMedicament } from '../services/pharmacySearchService'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'

const route = useRoute()
const router = useRouter()
const ordonnance = useOrdonnanceStore()
const searchInput = ref(String(route.query.q ?? ''))
const filter = ref(['toutes', 'ouvertes', 'proches', 'prix'].includes(route.query.tri) ? route.query.tri : 'toutes')
const state = ref('idle')
const results = ref([])
const medicines = ref([])
const alternatives = ref([])
const errorMessage = ref('')
const locationAvailable = ref(false)
const locationPermissionDenied = ref(false)
const neighborhood = ref('')
const isNeighborhoodEntryOpen = ref(false)
const recentSearches = ref([])

const query = computed(() => String(route.query.q ?? '').trim())
const matchingMedicine = computed(() => medicines.value[0] ?? null)
const displayedMedicine = computed(() => matchingMedicine.value ? `${matchingMedicine.value.nom} ${matchingMedicine.value.dosage}` : query.value)
const countedResults = computed(() => results.value.length)
const filteredAndSortedResults = computed(() => {
  let list = [...results.value]
  if (filter.value === 'ouvertes') list = list.filter((pharmacy) => pharmacy.status === 'ouverte')
  if (filter.value === 'toutes') list.sort((a, b) => Number(b.status === 'ouverte') - Number(a.status === 'ouverte') || a.distanceKm - b.distanceKm)
  if (filter.value === 'proches') list.sort((a, b) => a.distanceKm - b.distanceKm)
  if (filter.value === 'prix') list.sort((a, b) => a.prixUnitaire - b.prixUnitaire)
  return list
})
const resultHeading = computed(() => `${countedResults.value} pharmacie${countedResults.value === 1 ? '' : 's'} ${countedResults.value === 1 ? 'a' : 'ont'} ${displayedMedicine.value}`)

function saveRecentSearch(value) {
  if (!value.trim()) return
  const normalized = value.trim()
  recentSearches.value = [normalized, ...recentSearches.value.filter((item) => item.toLocaleLowerCase('fr') !== normalized.toLocaleLowerCase('fr'))].slice(0, 5)
}

// Position GPS du client, envoyée à l'API pour calculer les distances
const userPosition = ref(null)
let locationPromise = null

// Demande la position une seule fois, même si plusieurs recherches s'enchaînent
function ensureLocation() {
  locationPromise ??= checkLocation()
  return locationPromise
}

async function checkLocation() {
  if (!navigator.geolocation) {
    locationAvailable.value = false
    return
  }
  try {
    const position = await new Promise((resolve, reject) => navigator.geolocation.getCurrentPosition(resolve, reject, { timeout: 3000, maximumAge: 300000 }))
    locationAvailable.value = Number.isFinite(position.coords.latitude)
    if (locationAvailable.value) {
      userPosition.value = { lat: position.coords.latitude, lng: position.coords.longitude }
    }
  } catch (error) {
    locationAvailable.value = false
    locationPermissionDenied.value = error.code === error.PERMISSION_DENIED
  }
}

async function loadResults(value = query.value) {
  const cleanQuery = value.trim()
  if (!cleanQuery) {
    results.value = []
    medicines.value = []
    state.value = 'empty-query'
    return
  }
  state.value = 'loading'
  errorMessage.value = ''
  try {
    await ensureLocation()
    const response = await getPharmaciesParMedicament(cleanQuery, userPosition.value)
    results.value = response.pharmacies
    medicines.value = response.medicines
    alternatives.value = response.alternatives
    state.value = response.pharmacies.length ? 'ready' : 'no-results'
    saveRecentSearch(cleanQuery)
  } catch (error) {
    errorMessage.value = error.message || 'La recherche est temporairement indisponible.'
    state.value = 'error'
  }
}

function submitSearch() {
  const cleanQuery = searchInput.value.trim()
  router.push({ name: 'recherche-resultats', query: cleanQuery ? { q: cleanQuery, ...(filter.value !== 'toutes' ? { tri: filter.value } : {}) } : {} })
}

function selectFilter(value) {
  filter.value = value
  router.replace({ query: { ...(query.value ? { q: query.value } : {}), ...(value !== 'toutes' ? { tri: value } : {}) } })
}

function openPharmacy(pharmacy) {
  const selectedMedicine = matchingMedicine.value
  if (!selectedMedicine) return
  const targetMedicine = ordonnance.medicines.find((medicine) => medicine.id === pharmacy.medicineId)
  if (!targetMedicine) {
    ordonnance.medicines.unshift({ id: pharmacy.medicineId, name: pharmacy.medicineName, dosage: pharmacy.dosage, quantity: 1 })
    // Médicament cherché à la main : il ne vient pas d'une ordonnance enregistrée
    ordonnance.ordonnanceId = null
  }
  ordonnance.selectedSearchMedicineId = pharmacy.medicineId
  router.push({
    name: 'pharmacie-detail',
    params: { id: pharmacy.id },
    query: { q: query.value, medicamentId: pharmacy.medicineId, ...(route.query.tri ? { tri: route.query.tri } : {}) },
  })
}

function clearHistory() {
  recentSearches.value = []
}

function searchAlternative(alternative) {
  searchInput.value = alternative
  router.push({ name: 'recherche-resultats', query: { q: alternative } })
}

function requestNeighborhood() {
  if (neighborhood.value.trim()) {
    locationAvailable.value = true
    isNeighborhoodEntryOpen.value = false
  }
}

watch(() => route.query.q, (value) => {
  searchInput.value = String(value ?? '')
  loadResults(searchInput.value)
}, { immediate: true })
watch(() => route.query.tri, (value) => {
  filter.value = ['toutes', 'ouvertes', 'proches', 'prix'].includes(value) ? value : 'toutes'
})
onMounted(ensureLocation)
</script>

<template>
  <main class="page search-results-page">
    <div class="page__content">
      <header class="results-header">
        <button class="back-button" type="button" aria-label="Retour" @click="router.back()">‹</button>
        <form class="search-form surface" @submit.prevent="submitSearch">
          <span aria-hidden="true">⌕</span>
          <input v-model="searchInput" type="search" aria-label="Rechercher un médicament" placeholder="Nom du médicament" />
          <button v-if="searchInput" class="clear-search" type="button" aria-label="Effacer la recherche" @click="searchInput = ''">×</button>
        </form>
      </header>

      <template v-if="state === 'empty-query'">
        <section class="empty-query surface">
          <h1>Rechercher un médicament</h1>
          <p>Saisissez un nom de médicament ou un principe actif.</p>
          <div v-if="recentSearches.length" class="recent-searches">
            <div class="recent-heading"><h2>Dernières recherches</h2><button type="button" @click="clearHistory">Effacer l’historique</button></div>
            <button v-for="item in recentSearches" :key="item" class="recent-item" type="button" @click="searchInput = item; submitSearch()">{{ item }}</button>
          </div>
        </section>
      </template>

      <template v-else-if="state === 'loading'">
        <div class="skeleton skeleton-heading"></div>
        <div class="skeleton-filter-row"><span v-for="item in 4" :key="item" class="skeleton skeleton-pill"></span></div>
        <div class="skeleton-cards"><article v-for="item in 4" :key="item" class="surface result-skeleton"><span class="skeleton"></span><span class="skeleton"></span><span class="skeleton"></span></article></div>
      </template>

      <section v-else-if="state === 'error'" class="state-panel surface" role="alert">
        <h1>La recherche n’a pas abouti</h1><p>{{ errorMessage }}</p><button class="primary-button" type="button" @click="loadResults()">Réessayer</button>
      </section>

      <template v-else-if="state === 'no-results'">
        <section class="state-panel surface">
          <h1>Aucune pharmacie n'a ce médicament pour le moment</h1>
          <p>Vérifiez l’orthographe ou essayez le nom du principe actif.</p>
          <div v-if="alternatives.length" class="alternatives"><h2>Alternatives</h2><button v-for="alternative in alternatives" :key="alternative" type="button" @click="searchAlternative(alternative)">{{ alternative }} ›</button></div>
        </section>
      </template>

      <template v-else-if="state === 'ready'">
        <section class="results-summary"><h1>{{ resultHeading }}</h1><RouterLink v-if="matchingMedicine" class="medicine-detail-link" :to="{ name: 'produit-detail', params: { code: matchingMedicine.code || matchingMedicine.id } }">Voir la fiche du médicament</RouterLink><div v-if="medicines.length > 1" class="dosage-options" aria-label="Choisir un dosage"><button v-for="medicine in medicines" :key="medicine.id" type="button" @click="searchAlternative(medicine.nom)">{{ medicine.dosage }}</button></div></section>
        <FiltresPastilles :model-value="filter" :nearest-disabled="!locationAvailable" @update:model-value="selectFilter" />
        <p v-if="!locationAvailable" class="location-note">{{ locationPermissionDenied ? 'Position indisponible ou refusée.' : 'Les distances nécessitent votre position.' }} <button type="button" @click="isNeighborhoodEntryOpen = !isNeighborhoodEntryOpen">Indiquer mon quartier</button></p>
        <form v-if="isNeighborhoodEntryOpen" class="neighborhood-form surface" @submit.prevent="requestNeighborhood"><label for="neighborhood">Votre quartier</label><input id="neighborhood" v-model="neighborhood" placeholder="Ex. Poto-Poto" /><button type="submit" :disabled="!neighborhood.trim()">Valider</button></form>
        <p v-if="filter === 'proches' && !locationAvailable" class="disabled-filter-note">Autorisez la position ou indiquez votre quartier pour trier par proximité.</p>
        <section class="pharmacy-results" aria-label="Pharmacies disponibles"><PharmacieResultatCard v-for="pharmacy in filteredAndSortedResults" :key="`${pharmacy.id}-${pharmacy.medicineId}`" :pharmacy="pharmacy" :hide-distance="!locationAvailable" @select="openPharmacy" /></section>
        <p v-if="!filteredAndSortedResults.length" class="no-filter-results">Aucune pharmacie ouverte ne correspond à ce filtre.</p>
        <p class="price-disclaimer">Prix indicatifs, confirmés par la pharmacie.</p>
      </template>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.search-results-page { text-align: left; }.results-header { display: grid; grid-template-columns: 44px minmax(0, 1fr); align-items: center; gap: 10px; margin-bottom: 18px; }.back-button { width: 44px; height: 44px; border: 1px solid var(--color-border); border-radius: 12px; background: var(--color-surface); color: var(--color-primary); font-size: 30px; line-height: 1; cursor: pointer; }.search-form { display: flex; min-width: 0; min-height: 48px; align-items: center; gap: 9px; padding: 0 12px; color: var(--color-primary); }.search-form input { width: 100%; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--color-text); font: inherit; font-size: 14px; }.clear-search { width: 44px; height: 44px; border: 0; background: transparent; color: var(--color-text-muted); font-size: 22px; cursor: pointer; }
.results-summary { margin-bottom: 12px; }.results-summary h1 { margin: 0 0 8px; color: var(--color-text); font-size: 20px; font-weight: 800; line-height: 1.3; }.medicine-detail-link { display: inline-flex; min-height: 44px; align-items: center; color: var(--color-primary); font-size: 12px; font-weight: 800; text-decoration: underline; text-underline-offset: 3px; }.dosage-options { display: flex; gap: 8px; overflow-x: auto; }.dosage-options button { min-height: 44px; padding: 8px 12px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }
.pharmacy-results { display: grid; gap: 10px; }.price-disclaimer { margin: 16px 0 0; color: var(--color-text-muted); font-size: 12px; text-align: center; }.location-note, .disabled-filter-note { margin: 4px 0 12px; color: var(--color-text-muted); font-size: 12px; line-height: 1.4; }.location-note button { min-height: 44px; padding: 6px 4px; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-weight: 800; text-decoration: underline; cursor: pointer; }.disabled-filter-note { margin-top: 0; }.neighborhood-form { display: grid; gap: 8px; margin: 8px 0 12px; padding: 12px; }.neighborhood-form label { font-size: 12px; font-weight: 800; }.neighborhood-form input { min-height: 44px; padding: 8px 10px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-bg); color: var(--color-text); font: inherit; }.neighborhood-form button { min-height: 44px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: #fff; font: inherit; font-weight: 800; }.neighborhood-form button:disabled { background: var(--color-text-muted); }.no-filter-results { padding: 18px; color: var(--color-text-muted); font-size: 13px; text-align: center; }
.empty-query, .state-panel { display: grid; gap: 12px; padding: 20px; }.empty-query h1, .state-panel h1 { margin: 0; color: var(--color-primary); font-size: 20px; line-height: 1.3; }.empty-query p, .state-panel > p { color: var(--color-text-muted); font-size: 13px; line-height: 1.5; }.recent-searches { display: grid; gap: 8px; margin-top: 8px; }.recent-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; }.recent-heading h2, .alternatives h2 { margin: 0; color: var(--color-text); font-size: 14px; }.recent-heading button { min-height: 44px; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 11px; font-weight: 800; cursor: pointer; }.recent-item { min-height: 44px; border: 0; border-bottom: 1px solid var(--color-border); background: transparent; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; }.alternatives { display: grid; gap: 7px; margin-top: 4px; }.alternatives button { min-height: 44px; padding: 8px 0; border: 0; border-bottom: 1px solid var(--color-border); background: transparent; color: var(--color-primary); font: inherit; font-size: 13px; font-weight: 700; text-align: left; cursor: pointer; }.primary-button { min-height: 48px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: #fff; font: inherit; font-weight: 800; cursor: pointer; }
.skeleton { display: block; border-radius: 8px; background: linear-gradient(90deg, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 25%, var(--color-surface) 45%, color-mix(in srgb, var(--color-border) 35%, var(--color-bg)) 65%); background-size: 240% 100%; animation: shimmer 1.2s ease-in-out infinite; }.skeleton-heading { width: 75%; height: 25px; margin: 0 0 14px; }.skeleton-filter-row { display: flex; gap: 8px; overflow: hidden; margin-bottom: 12px; }.skeleton-pill { flex: 0 0 92px; height: 44px; border-radius: var(--radius-full); }.skeleton-cards { display: grid; gap: 10px; }.result-skeleton { display: grid; gap: 12px; padding: 15px; }.result-skeleton .skeleton:nth-child(1) { width: 65%; height: 16px; }.result-skeleton .skeleton:nth-child(2) { width: 38%; height: 12px; }.result-skeleton .skeleton:nth-child(3) { height: 26px; }@keyframes shimmer { to { background-position: -200% 0; } }
</style>
