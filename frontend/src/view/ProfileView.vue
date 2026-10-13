<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { useAuthStore } from '../stores/authStore'
import { ordonnancesMock } from '../mocks/pharmacyDetailMock'
import { useReservationsStore } from '../stores/reservationsStore'

const router = useRouter()
const auth = useAuthStore()
const reservations = useReservationsStore()
const ongoingPrescriptionCount = computed(() => ordonnancesMock.filter((prescription) => prescription.statut === 'En cours').length)
</script>

<template>
  <main class="page"><div class="page__content"><div class="view-heading"><h1>Mon profil</h1><p>Gérez vos informations personnelles.</p></div><section class="surface profile-card"><div class="profile-avatar">E</div><strong>{{ auth.user.firstName }}</strong><span>{{ auth.user.city }}</span></section><section class="surface settings"><button class="setting-link" type="button" @click="router.push({ name: 'profile-ordonnances' })"><span><strong>Mes ordonnances</strong><small>Historique de vos ordonnances</small></span><span v-if="ongoingPrescriptionCount" class="setting-pill">{{ ongoingPrescriptionCount }} en cours</span><b>›</b></button><button class="setting-link" type="button" @click="router.push({ name: 'reservations' })"><span><strong>Mes réservations</strong><small>Suivez vos demandes en pharmacie</small></span><span v-if="reservations.readyCount" class="setting-pill">{{ reservations.readyCount }} prête{{ reservations.readyCount === 1 ? '' : 's' }}</span><b>›</b></button><button type="button">Mes informations <b>›</b></button><button type="button">Notifications <b>›</b></button><button type="button">Aide et assistance <b>›</b></button></section></div><BottomNav /></main>
</template>

<style scoped>
.profile-card { display: grid; justify-items: center; gap: 5px; padding: 25px; margin-bottom: 14px; }.profile-avatar { display: grid; place-items: center; width: 64px; height: 64px; margin-bottom: 5px; border-radius: 50%; background: #d29a64; color: white; font-size: 24px; font-weight: 800; }.profile-card strong { font-size: 18px; }.profile-card span { color: var(--color-text-muted); font-size: 12px; }.settings { overflow: hidden; }.settings button { display: flex; min-height: 60px; align-items: center; justify-content: space-between; gap: 10px; width: 100%; padding: 12px 16px; border: 0; border-bottom: 1px solid var(--color-border); background: transparent; color: var(--color-text); text-align: left; font-size: 12px; cursor: pointer; }.settings button:last-child { border-bottom: 0; }.settings button.setting-link > span:first-child { display: grid; flex: 1; gap: 4px; }.settings button.setting-link strong { color: var(--color-text); font-size: 13px; }.settings button.setting-link small { color: var(--color-text-muted); font-size: 11px; }.settings b { color: var(--color-text-muted); font-size: 18px; }.setting-pill { flex: 0 0 auto; padding: 5px 8px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: 10px; font-weight: 800; }
</style>