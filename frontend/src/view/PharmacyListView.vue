<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { usePharmacyStore } from '../stores/pharmacyStore'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'

const router = useRouter()
const store = usePharmacyStore()
const ordonnance = useOrdonnanceStore()
const pharmacies = computed(() => ordonnance.pharmacies.filter((pharmacy) => (
  pharmacy.name.toLocaleLowerCase('fr').includes(store.search.trim().toLocaleLowerCase('fr'))
)))

function submitMedicineSearch() {
  router.push({ name: 'recherche-resultats', query: store.search.trim() ? { q: store.search.trim() } : {} })
}
</script>

<template>
  <main class="page"><div class="page__content"><div class="view-heading"><h1>Rechercher un médicament</h1><p>Disponibilité et prix à Brazzaville</p></div><form class="filter surface" @submit.prevent="submitMedicineSearch"><span>⌕</span><input v-model="store.search" placeholder="Rechercher un médicament" aria-label="Rechercher un médicament" /><button type="submit" aria-label="Lancer la recherche">Rechercher</button></form><section class="pharmacy-list"><article v-for="pharmacy in pharmacies" :key="pharmacy.id" class="surface pharmacy"><div class="pharmacy__top"><strong>{{ pharmacy.name }}</strong><span class="available" :class="{ closed: pharmacy.status === 'fermée' }">{{ pharmacy.status === 'ouverte' ? 'Ouverte' : 'Fermée' }}</span></div><p>{{ pharmacy.distanceKm.toFixed(1) }} km · Stocks et prix à vérifier</p><button type="button" @click="router.push({ name: 'pharmacie-detail', params: { id: pharmacy.id } })">Voir les médicaments</button></article></section></div><BottomNav /></main>
</template>

<style scoped>
.filter { display: flex; gap: 10px; align-items: center; padding: 4px 8px 4px 13px; margin-bottom: 16px; color: var(--color-text-muted); }.filter input { width: 100%; min-height: 44px; border: 0; outline: 0; background: none; color: var(--color-text); font-size: 13px; }.filter > button { min-height: 44px; padding: 0 10px; border: 0; border-radius: 8px; background: var(--color-primary); color: #fff; font-size: 11px; font-weight: 800; cursor: pointer; }.pharmacy-list { display: grid; gap: 10px; }.pharmacy { padding: 16px; }.pharmacy__top { display: flex; justify-content: space-between; gap: 10px; }.pharmacy strong { font-size: 14px; }.pharmacy p { margin: 7px 0 14px; color: var(--color-text-muted); font-size: 11px; }.available { color: var(--color-primary); font-size: 10px; font-weight: 800; }.available.closed { color: var(--color-text-muted); }.pharmacy button { width: 100%; min-height: 44px; padding: 9px; border: 0; border-radius: 8px; background: var(--color-primary-light); color: var(--color-primary); font-size: 12px; font-weight: 800; cursor: pointer; }
</style>