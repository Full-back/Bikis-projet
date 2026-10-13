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

onMounted(async () => {
  ordonnances.value = await getOrdonnances()
})
</script>

<template>
  <main class="page"><div class="page__content">
    <div class="view-heading"><button class="back-link" type="button" @click="router.push({ name: 'profile' })">‹ Retour au profil</button><h1>Mes ordonnances</h1><p>Historique de vos documents prescrits.</p></div>
    <div class="filters" role="group" aria-label="Filtrer les ordonnances"><button v-for="filter in filters" :key="filter" type="button" :class="{ active: activeFilter === filter }" :aria-pressed="activeFilter === filter" @click="activeFilter = filter">{{ filter }}</button></div>
    <p v-if="ongoingCount" class="ongoing-count">{{ ongoingCount }} en cours</p>
    <section class="prescriptions" aria-label="Historique des ordonnances">
      <RouterLink v-for="prescription in filteredPrescriptions" :key="prescription.id" :to="{ name: 'profile-ordonnance-detail', params: { id: prescription.id } }" class="surface prescription">
        <span class="prescription-copy"><strong>Ordonnance du {{ formattedDate(prescription.creeLe) }}</strong><small>{{ prescription.medecin }} · {{ prescription.medicaments.length }} médicaments</small></span>
        <span class="prescription-status">{{ prescription.statut === 'en_cours' ? 'En cours' : 'Terminée' }}</span><b aria-hidden="true">›</b>
      </RouterLink>
      <p v-if="!filteredPrescriptions.length" class="surface empty-filter">Aucune ordonnance {{ activeFilter.toLocaleLowerCase('fr') }}.</p>
    </section>
  </div><BottomNav /></main>
</template>

<style scoped>
.back-link { min-height: 44px; margin: 0 0 10px; padding: 0; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }.filters { display: flex; justify-content: center; gap: 8px; overflow-x: auto; margin: 4px 0 10px; }.filters button { flex: 0 0 auto; min-height: 44px; padding: 8px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }.filters button.active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }.ongoing-count { margin: 0 0 10px; color: var(--color-text-muted); font-size: 12px; }.prescriptions { display: grid; gap: 10px; }.prescription { display: flex; min-height: 68px; align-items: center; gap: 10px; padding: 13px; color: var(--color-text); text-decoration: none; }.prescription-copy { display: grid; flex: 1; gap: 4px; }.prescription-copy strong { font-size: 13px; }.prescription-copy small { color: var(--color-text-muted); font-size: 11px; }.prescription-status { color: var(--color-primary); font-size: 11px; font-weight: 800; }.prescription b { color: var(--color-text-muted); font-size: 20px; }.empty-filter { padding: 18px; color: var(--color-text-muted); font-size: 13px; text-align: center; }
</style>
