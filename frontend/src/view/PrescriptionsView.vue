<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { getOrdonnances } from '../services/ordonnancesService'

const router = useRouter()
const activeFilter = ref('Toutes')
const ordonnances = ref([])
const filters = ['Toutes', 'En cours', 'Terminées']
const filteredPrescriptions = computed(() => ordonnances.value.filter((prescription) => (
  activeFilter.value === 'Toutes' || prescription.statut === (activeFilter.value === 'En cours' ? 'en_cours' : 'terminee')
)))
const ongoingCount = computed(() => ordonnances.value.filter((prescription) => prescription.statut === 'en_cours').length)
const formattedDate = (date) => new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' }).format(new Date(date))
const state = ref('loading') // loading | ready | error
const errorMessage = ref('')

function resume(prescription) {
  const nb = prescription.medicaments.length
  return [prescription.medecin, `${nb} médicament${nb > 1 ? 's' : ''}`].filter(Boolean).join(' · ')
}

async function charger() {
  state.value = 'loading'
  try {
    ordonnances.value = await getOrdonnances()
    state.value = 'ready'
  } catch (error) {
    errorMessage.value = error.message
    state.value = 'error'
  }
}

onMounted(charger)
</script>

<template>
  <main class="page"><div class="page__content">
    <div class="view-heading"><button class="back-link" type="button" @click="router.push({ name: 'profile' })">‹ Retour au profil</button><h1>Mes ordonnances</h1><p>Historique de vos documents prescrits.</p></div>
    <div class="filters" role="group" aria-label="Filtrer les ordonnances"><button v-for="filter in filters" :key="filter" type="button" :class="{ active: activeFilter === filter }" :aria-pressed="activeFilter === filter" @click="activeFilter = filter">{{ filter }}</button></div>
    <p v-if="ongoingCount" class="ongoing-count">{{ ongoingCount }} en cours</p>
    <section v-if="state === 'loading'" class="prescriptions" aria-busy="true">
      <div v-for="item in 3" :key="item" class="surface prescription prescription--skeleton"></div>
    </section>
    <section v-else-if="state === 'error'" class="surface empty-filter" role="alert">
      <p>{{ errorMessage }}</p>
      <button type="button" class="primary-small" @click="charger">Réessayer</button>
    </section>
    <section v-else-if="!ordonnances.length" class="surface empty-filter">
      <p>Vos ordonnances scannées apparaîtront ici, pour relancer une recherche en un clic.</p>
      <button type="button" class="primary-small" @click="router.push({ name: 'scan' })">Scanner une ordonnance</button>
    </section>
    <section v-else class="prescriptions" aria-label="Historique des ordonnances">
      <RouterLink v-for="prescription in filteredPrescriptions" :key="prescription.id" :to="{ name: 'profile-ordonnance-detail', params: { id: prescription.id } }" class="surface prescription">
        <span class="prescription-copy"><strong>Ordonnance du {{ formattedDate(prescription.creeLe) }}</strong><small>{{ resume(prescription) }}</small></span>
        <span class="prescription-status">{{ prescription.statut === 'en_cours' ? 'En cours' : 'Terminée' }}</span><b aria-hidden="true">›</b>
      </RouterLink>
      <p v-if="!filteredPrescriptions.length" class="surface empty-filter">Aucune ordonnance {{ activeFilter.toLocaleLowerCase('fr') }}.</p>
    </section>
  </div><BottomNav /></main>
</template>

<style scoped>
.back-link { min-height: 44px; margin: 0 0 10px; padding: 0; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }.filters { display: flex; justify-content: center; gap: 8px; overflow-x: auto; margin: 4px 0 10px; }.filters button { flex: 0 0 auto; min-height: 44px; padding: 8px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }.filters button.active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }.ongoing-count { margin: 0 0 10px; color: var(--color-text-muted); font-size: 12px; }.prescriptions { display: grid; gap: 10px; }.prescription { display: flex; min-height: 68px; align-items: center; gap: 10px; padding: 13px; color: var(--color-text); text-decoration: none; }.prescription-copy { display: grid; flex: 1; gap: 4px; }.prescription-copy strong { font-size: 13px; }.prescription-copy small { color: var(--color-text-muted); font-size: 11px; }.prescription-status { color: var(--color-primary); font-size: 11px; font-weight: 800; }.prescription b { color: var(--color-text-muted); font-size: 20px; }.empty-filter { padding: 18px; color: var(--color-text-muted); font-size: 13px; text-align: center; }.empty-filter p { margin: 0 0 12px; }.primary-small { min-height: 44px; padding: 0 16px; border: 0; border-radius: 8px; background: var(--color-primary); color: #fff; font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }.prescription--skeleton { opacity: .55; }
</style>
