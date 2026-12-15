<script setup>
import { onBeforeUnmount, onMounted, provide, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import { getOfficine, getTableauDeBord } from '../../services/proService'
import { usePushPro } from '../../composables/usePushPro'
import BanniereInstallation from '../../components/BanniereInstallation.vue'
import ThemeToggle from '../../components/common/ThemeToggle.vue'
import './pro.css'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const officine = ref(null)
const aTraiter = ref(0) // badge "Demandes"
let minuteur = null

const liens = [
  { name: 'pro-dashboard', label: 'Tableau de bord', icon: 'grid' },
  { name: 'pro-reservations', label: 'Demandes', icon: 'inbox' },
  { name: 'pro-stocks', label: 'Stocks', icon: 'box' },
  { name: 'pro-officine', label: 'Officine', icon: 'store' },
]

function estActif(name) {
  return route.name === name || (name === 'pro-reservations' && route.name === 'pro-reservation-detail')
}

// Nombre de demandes à traiter, rafraîchi toutes les 30 s (nouvelles réservations)
async function rafraichirCompteur() {
  try {
    aTraiter.value = (await getTableauDeBord()).reservations.attente
  } catch {
    // on garde l'ancienne valeur
  }
}

// Bandeau "activer les notifications" (masquable pour la session)
const push = usePushPro()
const bandeauMasque = ref(sessionStorage.getItem('bikis_push_bandeau') === 'masque')
function masquerBandeau() { bandeauMasque.value = true; sessionStorage.setItem('bikis_push_bandeau', 'masque') }

async function deconnexion() {
  // Cet appareil ne doit plus recevoir les alertes de la pharmacie une fois déconnecté
  if (push.actif.value) await push.desactiver().catch(() => {})
  await auth.logout()
  router.push({ name: 'pro-login' })
}

// Les pages enfants peuvent demander une mise à jour du badge / de l'officine
provide('pro', { officine, rafraichirCompteur, chargerOfficine: async () => { officine.value = await getOfficine() } })

onMounted(async () => {
  try { officine.value = await getOfficine() } catch { /* affiché vide */ }
  rafraichirCompteur()
  minuteur = setInterval(rafraichirCompteur, 30000)
  push.verifier()
})
onBeforeUnmount(() => clearInterval(minuteur))
</script>

<template>
  <div class="pro">
    <!-- Menu latéral (PC) / barre du haut (mobile) -->
    <aside class="pro-nav" aria-label="Espace pharmacie">
      <div class="pro-nav__brand">
        <img src="/images/bikis-logo-192x192.png" alt="" width="36" height="36" />
        <span>
          <strong>Bikis Pro</strong>
          <small>{{ officine?.nom ?? 'Ma pharmacie' }}</small>
        </span>
      </div>

      <nav class="pro-nav__links">
        <RouterLink v-for="lien in liens" :key="lien.name" :to="{ name: lien.name }" class="pro-nav__link" :class="{ active: estActif(lien.name) }" :aria-current="estActif(lien.name) ? 'page' : undefined">
          <svg v-if="lien.icon === 'grid'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5" /><rect x="13" y="4" width="7" height="7" rx="1.5" /><rect x="4" y="13" width="7" height="7" rx="1.5" /><rect x="13" y="13" width="7" height="7" rx="1.5" /></svg>
          <svg v-else-if="lien.icon === 'inbox'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 13.5 6.5 5h11l2.5 8.5V19a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-5.5Z" stroke-linejoin="round" /><path d="M4 13.5h4.5l1.5 2.5h4l1.5-2.5H20" stroke-linejoin="round" /></svg>
          <svg v-else-if="lien.icon === 'box'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" stroke-linejoin="round" /><path d="m4 7.5 8 4.5 8-4.5M12 12v9" stroke-linejoin="round" /></svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 10 5.5 4h13L20 10M4 10v10h16V10M4 10h16" stroke-linejoin="round" /><path d="M12 13v4M10 15h4" stroke-linecap="round" /></svg>
          <span>{{ lien.label }}</span>
          <b v-if="lien.name === 'pro-reservations' && aTraiter" class="badge" :aria-label="`${aTraiter} demande(s) à traiter`">{{ aTraiter }}</b>
        </RouterLink>
      </nav>

      <div class="pro-nav__foot">
        <small>{{ auth.user?.name }}</small>
        <ThemeToggle class="theme-pro" />
        <button type="button" @click="deconnexion">Se déconnecter</button>
      </div>
    </aside>

    <main class="pro-main">
      <div v-if="push.etat.value === 'inactif' && !bandeauMasque" class="bandeau-push" role="region" aria-label="Notifications">
        <span>🔔 <strong>Ne manquez aucune réservation</strong> : activez les alertes sur cet appareil.</span>
        <button type="button" class="pro-btn pro-btn--small" :disabled="push.occupe.value" @click="push.activer">Activer</button>
        <button type="button" class="fermer" aria-label="Masquer ce message" @click="masquerBandeau">✕</button>
      </div>
      <p v-if="push.erreur.value && !bandeauMasque" class="pro-error" role="alert">{{ push.erreur.value }}</p>
      <BanniereInstallation v-if="route.name === 'pro-dashboard'" />
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.pro { min-height: 100svh; background: var(--color-bg); color: var(--color-text); text-align: left; }
.pro-nav { position: fixed; z-index: 30; display: flex; flex-direction: column; gap: 6px; background: var(--color-primary); color: #fff; }
.pro-nav__brand { display: flex; align-items: center; gap: 10px; }
.pro-nav__brand img { border-radius: 10px; background: #fff; }
.pro-nav__brand span { display: grid; min-width: 0; }
.pro-nav__brand strong { font-size: 15px; }
.pro-nav__brand small { overflow: hidden; color: rgb(255 255 255 / 75%); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
.pro-nav__link { position: relative; display: flex; align-items: center; gap: 10px; min-height: 44px; padding: 0 12px; border-radius: 10px; color: rgb(255 255 255 / 80%); font-size: 14px; font-weight: 700; text-decoration: none; }
.pro-nav__link svg { flex-shrink: 0; width: 20px; height: 20px; }
.pro-nav__link:hover { background: rgb(255 255 255 / 10%); color: #fff; }
.pro-nav__link.active { background: #fff; color: var(--color-primary); }
.badge { display: grid; min-width: 20px; height: 20px; margin-left: auto; place-items: center; padding: 0 6px; border-radius: 999px; background: var(--color-accent); color: #1c2420; font-size: 12px; }
.pro-nav__foot { display: grid; gap: 6px; }
.pro-nav__foot small { color: rgb(255 255 255 / 75%); font-size: 12px; }
.pro-nav__foot .theme-pro { justify-self: start; width: 40px; padding: 0; border-radius: 50%; }
.pro-nav__foot button { min-height: 40px; border: 1px solid rgb(255 255 255 / 40%); border-radius: 10px; background: transparent; color: #fff; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.pro-main { padding: 20px 16px 110px; }
.bandeau-push { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 16px; padding: 12px 14px; border: 1px solid var(--color-accent); border-radius: 14px; background: color-mix(in srgb, var(--color-accent) 14%, var(--color-surface)); font-size: 14px; }
.bandeau-push span { flex: 1 1 240px; }
.bandeau-push .fermer { border: 0; background: none; color: var(--color-text-muted); font-size: 16px; cursor: pointer; }

/* Mobile : marque en haut, onglets en bas */
@media (max-width: 899px) {
  .pro-nav { inset: auto 0 0; flex-direction: row; padding: 6px 6px calc(6px + env(safe-area-inset-bottom, 0px)); }
  .pro-nav__brand, .pro-nav__foot { display: none; }
  .pro-nav__links { display: flex; flex: 1; gap: 4px; }
  .pro-nav__link { flex: 1; flex-direction: column; justify-content: center; gap: 2px; min-height: 56px; padding: 4px; font-size: 11px; }
  .pro-nav__link .badge { position: absolute; top: 4px; left: calc(50% + 6px); margin: 0; }
}

/* PC : menu latéral fixe, contenu en pleine largeur à droite */
@media (min-width: 900px) {
  .pro-nav { inset: 0 auto 0 0; width: 250px; padding: 20px 14px; }
  .pro-nav__brand { padding: 0 6px 18px; }
  .pro-nav__links { display: grid; gap: 4px; }
  .pro-nav__foot { margin-top: auto; padding: 0 6px; }
  .pro-main { margin-left: 250px; padding: 28px 32px 40px; }
}
</style>
