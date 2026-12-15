<script setup>
import { computed, onMounted, provide, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import { PAGES_ADMIN } from '../../router'
import { getPharmacies } from '../../services/adminService'
import ThemeToggle from '../../components/common/ThemeToggle.vue'
import '../pro/pro.css'
import './admin.css'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

// Le menu ne montre que les pages autorisées pour ce compte
const liens = computed(() => PAGES_ADMIN.filter((p) => auth.aPermission(p.permission)))
const enAttente = ref(0) // badge "Pharmacies" : demandes d'inscription à valider

function estActif(name) {
  return route.name === name || (name === 'admin-pharmacies' && route.name === 'admin-pharmacie-detail')
}

async function rafraichirCompteur() {
  if (!auth.aPermission('pharmacies')) return
  try { enAttente.value = (await getPharmacies()).compteurs.en_attente ?? 0 } catch { /* on garde l'ancienne valeur */ }
}

async function deconnexion() {
  await auth.logout()
  router.push({ name: 'admin-login' })
}

provide('admin', { rafraichirCompteur })
onMounted(rafraichirCompteur)
</script>

<template>
  <div class="pro admin">
    <aside class="pro-nav" aria-label="Administration">
      <div class="pro-nav__brand">
        <img src="/images/bikis-logo-192x192.png" alt="" width="36" height="36" />
        <span>
          <strong>Bikis Admin</strong>
          <small>{{ auth.user?.permissions?.includes('*') ? 'Super-administrateur' : 'Administrateur' }}</small>
        </span>
      </div>

      <nav class="pro-nav__links">
        <RouterLink v-for="lien in liens" :key="lien.name" :to="{ name: lien.name }" class="pro-nav__link" :class="{ active: estActif(lien.name) }" :aria-current="estActif(lien.name) ? 'page' : undefined">
          <svg v-if="lien.icon === 'chart'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20h16M7 16v-5M12 16V6M17 16v-8" stroke-linecap="round" /></svg>
          <svg v-else-if="lien.icon === 'store'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 10 5.5 4h13L20 10M4 10v10h16V10M4 10h16" stroke-linejoin="round" /><path d="M12 13v4M10 15h4" stroke-linecap="round" /></svg>
          <svg v-else-if="lien.icon === 'users'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5" /><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2 .8 3 3 3 6" stroke-linecap="round" /></svg>
          <svg v-else-if="lien.icon === 'pill'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-45 12 12)" /><path d="m9.5 9.5 5 5" stroke-linecap="round" /></svg>
          <svg v-else-if="lien.icon === 'key'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="8" cy="15" r="4" /><path d="m11 12 8-8M16 7l2 2M14 9l2 2" stroke-linecap="round" /></svg>
          <svg v-else-if="lien.icon === 'list'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4 6h1M4 12h1M4 18h1" stroke-linecap="round" /></svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3" /><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1" stroke-linecap="round" /></svg>
          <span>{{ lien.label }}</span>
          <b v-if="lien.name === 'admin-pharmacies' && enAttente" class="badge" :aria-label="`${enAttente} pharmacie(s) en attente`">{{ enAttente }}</b>
        </RouterLink>
      </nav>

      <div class="pro-nav__foot">
        <small>{{ auth.user?.name }}</small>
        <ThemeToggle class="theme-pro" />
        <button type="button" @click="deconnexion">Se déconnecter</button>
      </div>
    </aside>

    <main class="pro-main">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.pro { min-height: 100svh; background: var(--color-bg); color: var(--color-text); text-align: left; }
.pro-nav { position: fixed; z-index: 30; display: flex; flex-direction: column; gap: 6px; background: #1c2420; color: #fff; }
.pro-nav__brand { display: flex; align-items: center; gap: 10px; }
.pro-nav__brand img { border-radius: 10px; background: #fff; }
.pro-nav__brand span { display: grid; min-width: 0; }
.pro-nav__brand strong { font-size: 15px; }
.pro-nav__brand small { color: rgb(255 255 255 / 70%); font-size: 12px; }
.pro-nav__link { position: relative; display: flex; align-items: center; gap: 10px; min-height: 44px; padding: 0 12px; border-radius: 10px; color: rgb(255 255 255 / 80%); font-size: 14px; font-weight: 700; text-decoration: none; }
.pro-nav__link svg { flex-shrink: 0; width: 20px; height: 20px; }
.pro-nav__link:hover { background: rgb(255 255 255 / 10%); color: #fff; }
.pro-nav__link.active { background: var(--color-primary); color: #fff; }
.badge { display: grid; min-width: 20px; height: 20px; margin-left: auto; place-items: center; padding: 0 6px; border-radius: 999px; background: var(--color-accent); color: #1c2420; font-size: 12px; }
.pro-nav__foot { display: grid; gap: 6px; }
.pro-nav__foot small { color: rgb(255 255 255 / 70%); font-size: 12px; }
.pro-nav__foot .theme-pro { justify-self: start; width: 40px; padding: 0; border-radius: 50%; }
.pro-nav__foot button { min-height: 40px; border: 1px solid rgb(255 255 255 / 40%); border-radius: 10px; background: transparent; color: #fff; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.pro-main { padding: 20px 16px 110px; }

@media (max-width: 899px) {
  .pro-nav { inset: auto 0 0; flex-direction: row; padding: 6px 6px calc(6px + env(safe-area-inset-bottom, 0px)); }
  .pro-nav__brand, .pro-nav__foot { display: none; }
  .pro-nav__links { display: flex; flex: 1; gap: 2px; overflow-x: auto; }
  .pro-nav__link { flex: 1 0 64px; flex-direction: column; justify-content: center; gap: 2px; min-height: 56px; padding: 4px; font-size: 11px; }
  .pro-nav__link .badge { position: absolute; top: 4px; left: calc(50% + 6px); margin: 0; }
}

@media (min-width: 900px) {
  .pro-nav { inset: 0 auto 0 0; width: 250px; padding: 20px 14px; }
  .pro-nav__brand { padding: 0 6px 18px; }
  .pro-nav__links { display: grid; gap: 4px; }
  .pro-nav__foot { margin-top: auto; padding: 0 6px; }
  .pro-main { margin-left: 250px; padding: 28px 32px 40px; }
}
</style>
