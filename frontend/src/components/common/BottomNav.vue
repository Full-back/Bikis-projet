<script setup>
import { useRoute, useRouter } from 'vue-router'
import { computed, onMounted } from 'vue'
import { useReservationsStore } from '../../stores/reservationsStore'
import { useAuthStore } from '../../stores/authStore'
import { getReservations } from '../../services/reservationsService'
import { useRappels } from '../../composables/useRappels'

const router = useRouter(); const route = useRoute()
const reservations = useReservationsStore()
const auth = useAuthStore()

// Charge les réservations une seule fois (pour le badge "prête"), si connecté
onMounted(() => {
  if (auth.isAuthenticated && !reservations.charge) getReservations('toutes', reservations).catch(() => {})
})
const tabs = [
  { name: 'home', label: 'Accueil', icon: 'home' },
  { name: 'pharmacies', label: 'Recherche', icon: 'search' },
  { name: 'reservations', label: 'Réservations', icon: 'calendar-check' },
  { name: 'tracking', label: 'Suivi', icon: 'clock' },
  { name: 'profile', label: 'Profil', icon: 'user' },
]
// Point rouge sur "Suivi" si une prise de médicament est en retard
const { prisesEnAttente } = useRappels()
const active = computed(() => {
  if (String(route.name).startsWith('reservation-')) return 'reservations'
  if (String(route.name).startsWith('profile-')) return 'profile'
  return route.name
})
</script>

<template>
  <nav class="bottom-nav" aria-label="Navigation principale">
    <button
      v-for="tab in tabs"
      :key="tab.name"
      type="button"
      :class="{ active: active === tab.name }"
      :aria-current="active === tab.name ? 'page' : undefined"
      @click="router.push({ name: tab.name })"
    >
      <span class="bottom-nav__icon" aria-hidden="true">
        <span v-if="tab.name === 'reservations' && reservations.readyCount > 0" class="reservation-count">{{ reservations.readyCount }}</span>
        <span v-if="tab.name === 'tracking' && prisesEnAttente.length" class="dose-dot" aria-label="Prise en attente"></span>
        <svg v-if="tab.icon === 'clock'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <circle cx="12" cy="12" r="8.5" />
          <path d="M12 7.5V12l3 2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <svg v-else-if="tab.icon === 'home'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="m4 10.5 8-6.5 8 6.5v8a1 1 0 0 1-1 1h-4v-5h-6v5H5a1 1 0 0 1-1-1v-8Z" stroke-linejoin="round" />
        </svg>
        <svg v-else-if="tab.icon === 'search'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <circle cx="11" cy="11" r="6.5" />
          <path d="m20 20-3.8-3.8" stroke-linecap="round" />
        </svg>
        <svg v-else-if="tab.icon === 'document'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M7 3.8h7l4 4V20H7a2 2 0 0 1-2-2V5.8a2 2 0 0 1 2-2Z" stroke-linejoin="round" />
          <path d="M14 4v4h4M8.5 12h7M8.5 15.5h7" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <svg v-else-if="tab.icon === 'calendar-check'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <rect x="3.5" y="5" width="17" height="16" rx="2" />
          <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17m-12 5 2.2 2.2 4.8-4.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <circle cx="12" cy="8" r="3.2" />
          <path d="M5 20c1.2-3.6 4.2-5.5 7-5.5s5.8 1.9 7 5.5" stroke-linecap="round" />
        </svg>
      </span>
      <small>{{ tab.label }}</small>
    </button>
  </nav>
</template>

<style scoped>
.bottom-nav {
  position: fixed;
  right: 12px;
  bottom: calc(12px + env(safe-area-inset-bottom, 0px));
  left: 12px;
  z-index: 20;
  display: flex;
  height: 70px;
  padding: 7px;
  border: 1px solid color-mix(in srgb, var(--color-border) 72%, white);
  border-radius: 22px;
  background: color-mix(in srgb, var(--color-surface) 92%, transparent);
  box-shadow: 0 12px 30px rgb(31 92 76 / 13%);
  backdrop-filter: blur(18px);
}

.bottom-nav button {
  position: relative;
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  border: 0;
  border-radius: 16px;
  background: transparent;
  color: var(--color-text-muted);
  cursor: pointer;
  transition: color 160ms ease, background 160ms ease, transform 160ms ease;
}

.bottom-nav button:hover { color: var(--color-primary); }
.bottom-nav button:active { transform: scale(.96); }
.bottom-nav button.active { color: var(--color-primary); background: var(--color-primary-light); }
.bottom-nav__icon { display: grid; width: 22px; height: 22px; place-items: center; }
.bottom-nav__icon svg { width: 100%; height: 100%; }
.reservation-count { position: absolute; top: 4px; left: calc(50% + 4px); display: grid; min-width: 16px; height: 16px; place-items: center; padding: 0 4px; border: 2px solid var(--color-surface); border-radius: 999px; background: var(--color-danger); color: #fff; font-size: 8px; line-height: 1; }
.dose-dot { position: absolute; top: 6px; left: calc(50% + 7px); width: 9px; height: 9px; border: 2px solid var(--color-surface); border-radius: 50%; background: var(--color-danger); }
.bottom-nav small { font-size: 10px; font-weight: 800; letter-spacing: .01em; }

@media (min-width: 768px) {
  .bottom-nav {
    right: 50%;
    bottom: 18px;
    left: auto;
    width: min(100% - 64px, 560px);
    height: 72px;
    transform: translateX(50%);
    border: 1px solid color-mix(in srgb, var(--color-border) 72%, white);
    border-radius: 22px;
  }
}
</style>