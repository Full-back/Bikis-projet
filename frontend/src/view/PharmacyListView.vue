<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { usePharmacyStore } from '../stores/pharmacyStore'
import { getPharmacies, getPositionRapide } from '../services/pharmacieService'

const router = useRouter()
const route = useRoute()
const store = usePharmacyStore()

const pharmacies = ref([])
const state = ref('loading') // loading | ready | error
const errorMessage = ref('')
const filter = ref(route.query.filtre === 'garde' ? 'garde' : 'toutes')
const position = ref(null)

function submitMedicineSearch() {
  router.push({ name: 'recherche-resultats', query: store.search.trim() ? { q: store.search.trim() } : {} })
}

async function loadPharmacies() {
  state.value = 'loading'
  try {
    pharmacies.value = await getPharmacies({ position: position.value, garde: filter.value === 'garde' })
    state.value = 'ready'
  } catch (error) {
    errorMessage.value = error.message
    state.value = 'error'
  }
}

function selectFilter(value) {
  filter.value = value
  router.replace({ query: value === 'garde' ? { filtre: 'garde' } : {} })
}

watch(filter, loadPharmacies)

onMounted(async () => {
  position.value = await getPositionRapide() // null si refusée : la liste reste triée (ouvertes d'abord)
  loadPharmacies()
})
</script>

<template>
  <main class="page">
    <div class="page__content">
      <div class="view-heading"><h1>Rechercher un médicament</h1><p>Disponibilité et prix à Brazzaville</p></div>

      <form class="filter surface" role="search" @submit.prevent="submitMedicineSearch">
        <span aria-hidden="true">⌕</span>
        <input v-model="store.search" type="search" placeholder="Rechercher un médicament" aria-label="Rechercher un médicament" />
        <button type="submit">Rechercher</button>
      </form>

      <section class="nearby" aria-labelledby="nearby-title">
        <div class="nearby__head">
          <h2 id="nearby-title">Pharmacies autour de vous</h2>
          <p>{{ position ? 'Ouvertes d’abord, puis les plus proches.' : 'Activez la position pour voir les distances.' }}</p>
        </div>

        <div class="chips" role="group" aria-label="Filtrer les pharmacies">
          <button type="button" :class="{ active: filter === 'toutes' }" :aria-pressed="filter === 'toutes'" @click="selectFilter('toutes')">Toutes</button>
          <button type="button" :class="{ active: filter === 'garde' }" :aria-pressed="filter === 'garde'" @click="selectFilter('garde')">De garde</button>
        </div>

        <div v-if="state === 'loading'" class="pharmacy-list" aria-busy="true">
          <div v-for="item in 3" :key="item" class="surface pharmacy pharmacy--skeleton"></div>
        </div>

        <div v-else-if="state === 'error'" class="surface state" role="alert">
          <p>{{ errorMessage }}</p>
          <button type="button" class="retry" @click="loadPharmacies">Réessayer</button>
        </div>

        <p v-else-if="!pharmacies.length" class="surface state">
          {{ filter === 'garde' ? 'Aucune pharmacie de garde enregistrée pour le moment.' : 'Aucune pharmacie trouvée.' }}
        </p>

        <div v-else class="pharmacy-list">
          <article v-for="pharmacy in pharmacies" :key="pharmacy.id" class="surface pharmacy">
            <div class="pharmacy__top">
              <strong>{{ pharmacy.name }}</strong>
              <span class="status" :class="{ closed: pharmacy.status !== 'ouverte' }">
                {{ pharmacy.status !== 'ouverte' ? 'Fermée' : pharmacy.deGarde ? 'Ouverte · de garde' : `Ouverte jusqu’à ${pharmacy.closingTime}` }}
              </span>
            </div>
            <p>
              <template v-if="pharmacy.distanceKm != null">{{ pharmacy.distanceKm.toFixed(1) }} km · </template>{{ pharmacy.quartier || 'Brazzaville' }}
              <template v-if="pharmacy.repere"><br />{{ pharmacy.repere }}</template>
            </p>
            <div class="pharmacy__actions">
              <a v-if="pharmacy.telephone" class="action action--secondary" :href="`tel:${pharmacy.telephone}`">Appeler</a>
              <button type="button" class="action" @click="router.push({ name: 'pharmacie-detail', params: { id: pharmacy.id } })">Voir la fiche</button>
            </div>
          </article>
        </div>
      </section>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.filter { display: flex; gap: 10px; align-items: center; padding: 4px 8px 4px 13px; margin-bottom: 22px; color: var(--color-text-muted); }
.filter input { width: 100%; min-height: 44px; border: 0; outline: 0; background: none; color: var(--color-text); font-size: 14px; }
.filter > button { min-height: 44px; padding: 0 12px; border: 0; border-radius: 8px; background: var(--color-primary); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer; }
.nearby__head h2 { margin: 0 0 4px; color: var(--color-text); font-size: 17px; }
.nearby__head p { margin: 0 0 12px; color: var(--color-text-muted); font-size: 13px; }
.chips { display: flex; gap: 8px; margin-bottom: 14px; }
.chips button { min-height: 36px; padding: 0 14px; border: 1px solid var(--color-border); border-radius: 999px; background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.chips button.active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }
.pharmacy-list { display: grid; gap: 10px; }
.pharmacy { padding: 16px; }
.pharmacy--skeleton { min-height: 120px; opacity: .55; }
.pharmacy__top { display: flex; justify-content: space-between; gap: 10px; }
.pharmacy strong { font-size: 15px; }
.pharmacy p { margin: 7px 0 14px; color: var(--color-text-muted); font-size: 13px; line-height: 1.45; }
.status { flex-shrink: 0; color: var(--color-primary); font-size: 12px; font-weight: 800; }
.status.closed { color: var(--color-text-muted); }
.pharmacy__actions { display: flex; gap: 8px; }
.action { display: grid; flex: 1; min-height: 44px; place-items: center; padding: 9px; border: 0; border-radius: 8px; background: var(--color-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 800; text-decoration: none; cursor: pointer; }
.action--secondary { border: 1px solid var(--color-primary); background: transparent; color: var(--color-primary); }
.state { padding: 18px; color: var(--color-text-muted); font-size: 14px; }
.retry { margin-top: 10px; min-height: 40px; padding: 0 14px; border: 0; border-radius: 8px; background: var(--color-primary); color: #fff; font-weight: 800; cursor: pointer; }
@media (min-width: 900px) { .pharmacy-list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
