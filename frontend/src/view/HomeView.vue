<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/authStore'
import { useNotifications } from '../composables/useNotifications'
import { conseilsSante, conseilDuJour } from '../data/conseilsSante'
import BottomNav from '../components/common/BottomNav.vue'
import BanniereInstallation from '../components/BanniereInstallation.vue'
import ThemeToggle from '../components/common/ThemeToggle.vue'
import pharmacyImage from '../assets/images/image_1.jpg'
import scanBackground from '../assets/images/image_2.jpg'
import bikisLogo from '../assets/images/bikis-logo.png'

const router = useRouter()
const auth = useAuthStore()
const { notifications, nonLues, marquerLue, toutMarquerLu } = useNotifications()

const searchQuery = ref('')
const isNotificationMenuOpen = ref(false)
const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? '')
const displayName = computed(() => auth.user?.name ?? '')

// Astuce Bikis : conseil du jour, puis "suivant" pour en lire d'autres
const indexConseil = ref(conseilsSante.indexOf(conseilDuJour()))
const conseil = computed(() => conseilsSante[indexConseil.value])
function conseilSuivant() {
  indexConseil.value = (indexConseil.value + 1) % conseilsSante.length
}

const iconesNotification = { reservation: '✓', rappel: '💊', conseil: '💡' }

function onSearchSubmit() {
  const query = searchQuery.value.trim()
  if (!query) return
  router.push({ name: 'recherche-resultats', query: { q: query } })
}

function openNotification(notification) {
  marquerLue(notification.id)
  if (!notification.lien) return // une astuce se lit directement dans le menu
  isNotificationMenuOpen.value = false
  router.push(notification.lien)
}
</script>

<template>
  <main class="home">
    <!-- 1. En-tête fixe -->
    <header class="home__header">
      <div class="brand-lockup">
        <img class="brand-logo" :src="bikisLogo" alt="" />
        <span class="brand-name">Bikis</span>
        <span class="brand-city">Brazzaville</span>
      </div>

      <div class="header-actions">
        <RouterLink :to="{ name: 'bienvenue', query: { voir: '1' } }" class="icon-button aide-lien" title="Comment ça marche ?" aria-label="Comment ça marche ?">?</RouterLink>
        <ThemeToggle />
        <!-- Notifications : réservation prête, rappel de prise, Astuce Bikis -->
        <div class="notification-menu">
          <button
            class="icon-button"
            type="button"
            :aria-expanded="isNotificationMenuOpen"
            aria-haspopup="menu"
            :aria-label="nonLues ? `Notifications, ${nonLues} non lue(s)` : 'Notifications'"
            @click="isNotificationMenuOpen = !isNotificationMenuOpen"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            <span v-if="nonLues" class="notification-badge">{{ nonLues }}</span>
          </button>
          <!-- Clic à l'extérieur : ferme le menu -->
          <div v-if="isNotificationMenuOpen" class="menu-backdrop" @click="isNotificationMenuOpen = false"></div>
          <div v-if="isNotificationMenuOpen" class="notification-dropdown" role="menu">
            <div class="notification-dropdown__header">
              <strong>Notifications</strong>
              <button v-if="nonLues" type="button" @click="toutMarquerLu">Tout lire</button>
            </div>
            <button
              v-for="notification in notifications"
              :key="notification.id"
              class="notification-item"
              :class="[`notification-item--${notification.type}`, { 'notification-item--unread': !notification.lue }]"
              type="button"
              role="menuitem"
              @click="openNotification(notification)"
            >
              <span class="notification-item__icon" aria-hidden="true">{{ iconesNotification[notification.type] }}</span>
              <span class="notification-item__body">
                <strong>{{ notification.titre }}</strong>
                <small>{{ notification.texte }}</small>
              </span>
              <span v-if="!notification.lue" class="notification-item__dot" aria-label="Non lue"></span>
            </button>
            <p v-if="!auth.isAuthenticated" class="notification-hint">
              Connectez-vous pour être prévenu quand votre réservation est prête et recevoir vos rappels de prise.
            </p>
          </div>
        </div>

        <template v-if="!auth.isAuthenticated">
          <button class="auth-action" type="button" @click="router.push({ name: 'login' })">Se connecter</button>
          <button class="auth-action auth-action--primary" type="button" @click="router.push({ name: 'register' })">S'inscrire</button>
        </template>
        <button v-else class="avatar" type="button" :aria-label="`Mon profil (${displayName})`" @click="router.push({ name: 'profile' })">
          {{ displayName.charAt(0).toUpperCase() }}
        </button>
      </div>
    </header>

    <div class="home__content">
      <!-- Proposition d'installation (masquée si déjà installée ou "Plus tard") -->
      <BanniereInstallation />

      <!-- 2. Petit texte de présentation -->
      <section class="intro" :style="{ '--intro-image': `url(${pharmacyImage})` }">
        <div class="intro__text">
          <p class="intro__eyebrow">Bikis · Brazzaville</p>
          <h1>Trouvez vos médicaments, sans faire le tour des pharmacies.</h1>
          <p>Vérifiez la disponibilité en temps réel, réservez et retirez en pharmacie.</p>
        </div>
      </section>

      <!-- 3. Salutation + recherche -->
      <section class="greeting" aria-labelledby="greeting-title">
        <h2 id="greeting-title">{{ auth.isAuthenticated ? `Bonjour ${firstName} 👋` : 'Bonjour 👋' }}</h2>
        <p>Quel médicament cherchez-vous ?</p>
        <form class="search" role="search" @submit.prevent="onSearchSubmit">
          <svg class="search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="6.5" /><path d="m20 20-3.8-3.8" stroke-linecap="round" /></svg>
          <input v-model="searchQuery" type="search" class="search__input" placeholder="Doliprane, amoxicilline…" aria-label="Rechercher un médicament" enterkeyhint="search" />
          <button v-if="searchQuery" type="button" class="search__clear" aria-label="Effacer la recherche" @click="searchQuery = ''">×</button>
          <!-- Scanner le code-barres d'une boîte (comme Google Lens) -->
          <button type="button" class="search__barcode" aria-label="Scanner le code-barres d’un produit" title="Scanner un produit" @click="router.push({ name: 'scan-produit' })">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7V5h3M20 7V5h-3M4 17v2h3M20 17v2h-3M8 9v6M11 9v6M14 9v6M17 9v6" stroke-linecap="round" /></svg>
          </button>
        </form>
      </section>

      <div class="actions">
        <!-- 4. Carte Scanner une ordonnance -->
        <button class="scan-card" type="button" :style="{ '--scan-image': `url(${scanBackground})` }" @click="router.push({ name: 'scan' })">
          <span class="scan-card__title">Scanner une ordonnance</span>
          <span class="scan-card__hint">Prenez-la en photo : on trouve la pharmacie qui a tout.</span>
          <span class="scan-card__cta">Scanner maintenant</span>
          <span class="prescription-paper" aria-hidden="true"><b>Rx</b><i></i><i></i><i></i></span>
        </button>

        <!-- 5. Bandeau Trouver une pharmacie -->
        <button class="nearby-banner" type="button" @click="router.push({ name: 'pharmacies' })">
          <span class="nearby-banner__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-6.1 7-11.5A7 7 0 0 0 5 9.5C5 14.9 12 21 12 21Z" /><path d="M12 7v5M9.5 9.5h5" stroke-linecap="round" /></svg>
          </span>
          <span class="nearby-banner__text">
            <strong>Trouver une pharmacie autour de moi</strong>
            <small>Ouvertes et de garde, les plus proches d’abord</small>
          </span>
          <span class="nearby-banner__chevron" aria-hidden="true">›</span>
        </button>
      </div>

      <!-- Astuce Bikis : conseil santé du jour -->
      <section class="tips-banner" aria-labelledby="tips-title" aria-live="polite">
        <span class="tips-banner__icon" aria-hidden="true">💡</span>
        <div class="tips-banner__text">
          <strong id="tips-title">Astuce Bikis · {{ conseil.titre }}</strong>
          <p>{{ conseil.texte }}</p>
          <small>Conseil général : en cas de doute, demandez à votre pharmacien ou médecin.</small>
        </div>
        <button class="tips-banner__next" type="button" aria-label="Conseil suivant" title="Conseil suivant" @click="conseilSuivant">›</button>
      </section>
    </div>

    <!-- 6. Barre du bas -->
    <BottomNav />
  </main>
</template>

<style scoped>
.home { min-height: 100svh; background: var(--color-bg); color: var(--color-text); }

/* ---------- En-tête fixe ---------- */
.home__header { position: fixed; top: 0; right: 0; left: 0; z-index: 30; display: flex; align-items: center; justify-content: space-between; gap: 12px; height: 68px; padding: 0 clamp(14px, 3vw, 40px); border-bottom: 1px solid var(--color-border); background: color-mix(in srgb, var(--color-bg) 92%, transparent); backdrop-filter: blur(14px); }
.brand-lockup { display: flex; align-items: center; gap: 6px; min-width: 0; }
.brand-logo { width: 42px; height: 42px; object-fit: contain; }
.brand-name { font-size: 20px; font-weight: 800; }
.brand-city { margin-left: 4px; padding: 3px 8px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: 12px; font-weight: 700; }
.header-actions { display: flex; align-items: center; gap: 8px; }
.icon-button { position: relative; display: grid; place-items: center; width: 44px; height: 44px; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); color: var(--color-text); cursor: pointer; }
.icon-button svg { width: 21px; height: 21px; }
.aide-lien { color: var(--color-primary); font-size: 18px; font-weight: 800; text-decoration: none; }
.notification-menu { position: relative; }
.notification-badge { position: absolute; top: -5px; right: -4px; display: grid; place-items: center; min-width: 19px; height: 19px; padding: 0 4px; border: 2px solid var(--color-bg); border-radius: 999px; background: var(--color-danger); color: #fff; font-size: 11px; font-weight: 800; }
.menu-backdrop { position: fixed; inset: 0; z-index: 1; }
.notification-dropdown { position: absolute; top: 52px; right: 0; z-index: 2; display: grid; width: min(320px, calc(100vw - 28px)); overflow: hidden; border: 1px solid var(--color-border); border-radius: 16px; background: var(--color-surface); box-shadow: 0 16px 35px rgb(12 49 37 / 18%); }
.notification-dropdown__header { display: flex; align-items: center; justify-content: space-between; padding: 14px 15px; border-bottom: 1px solid var(--color-border); font-size: 14px; }
.notification-dropdown__header button { border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
.notification-item { display: flex; align-items: flex-start; gap: 10px; max-height: 260px; padding: 12px 15px; border: 0; border-bottom: 1px solid var(--color-border); background: transparent; color: var(--color-text); text-align: left; cursor: pointer; }
.notification-item:hover, .notification-item--unread { background: color-mix(in srgb, var(--color-primary-light) 55%, transparent); }
.notification-item__icon { display: grid; flex-shrink: 0; place-items: center; width: 30px; height: 30px; border-radius: 9px; background: var(--color-primary-light); color: var(--color-primary); font-size: 14px; font-weight: 800; }
.notification-item--conseil .notification-item__icon { background: color-mix(in srgb, var(--color-accent) 30%, transparent); }
.notification-item__body { display: grid; flex: 1; gap: 3px; }
.notification-item strong { font-size: 13px; }
.notification-item small { color: var(--color-text-muted); font-size: 12px; line-height: 1.4; }
.notification-item__dot { flex-shrink: 0; width: 8px; height: 8px; margin-top: 6px; border-radius: 50%; background: var(--color-danger); }
.notification-hint { margin: 0; padding: 12px 15px; color: var(--color-text-muted); font-size: 12px; line-height: 1.4; }

/* Astuce Bikis */
.tips-banner { display: flex; align-items: flex-start; gap: 12px; padding: 16px; border: 1px solid color-mix(in srgb, var(--color-primary) 30%, var(--color-border)); border-radius: 16px; background: color-mix(in srgb, var(--color-primary-light) 70%, var(--color-surface)); }
.tips-banner__icon { display: grid; flex-shrink: 0; place-items: center; width: 42px; height: 42px; border-radius: 12px; background: var(--color-surface); font-size: 20px; }
.tips-banner__text { flex: 1; min-width: 0; }
.tips-banner__text strong { display: block; margin-bottom: 4px; color: var(--color-primary); font-size: 14px; }
.tips-banner__text p { margin: 0 0 6px; color: var(--color-text); font-size: 14px; line-height: 1.45; }
.tips-banner__text small { color: var(--color-text-muted); font-size: 12px; }
.tips-banner__next { flex-shrink: 0; width: 40px; height: 40px; border: 1px solid var(--color-border); border-radius: 50%; background: var(--color-surface); color: var(--color-primary); font-size: 24px; line-height: 1; cursor: pointer; }
.auth-action { min-height: 40px; padding: 0 12px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-surface); color: var(--color-primary); font: inherit; font-size: 13px; font-weight: 800; white-space: nowrap; cursor: pointer; }
.auth-action--primary { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }
.avatar { display: grid; place-items: center; width: 44px; height: 44px; border: 0; border-radius: 50%; background: var(--color-primary); color: #fff; font: inherit; font-size: 17px; font-weight: 800; cursor: pointer; }

/* ---------- Contenu (pleine largeur, seul le milieu défile) ---------- */
.home__content { display: grid; gap: 18px; width: 100%; padding: 86px clamp(14px, 3vw, 40px) calc(118px + env(safe-area-inset-bottom, 0px)); }

/* Présentation */
.intro { position: relative; overflow: hidden; border-radius: 20px; background: #17613f; }
.intro::before { content: ''; position: absolute; inset: -10px; background: var(--intro-image) center / cover no-repeat; filter: blur(3px); transform: scale(1.03); }
.intro::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgb(4 53 35 / 92%) 0%, rgb(6 91 55 / 72%) 55%, rgb(6 91 55 / 25%) 100%); }
.intro__text { position: relative; z-index: 1; max-width: 640px; padding: clamp(22px, 4vw, 40px); color: #fff; }
.intro__eyebrow { margin: 0 0 8px; color: #bdf0c9; font-size: 13px; font-weight: 700; }
.intro h1 { margin: 0 0 10px; font-size: clamp(22px, 3.2vw, 34px); font-weight: 800; line-height: 1.2; letter-spacing: -.3px; }
.intro p:last-child { margin: 0; color: rgb(255 255 255 / 85%); font-size: 15px; line-height: 1.5; }

/* Salutation + recherche */
.greeting h2 { margin: 0 0 2px; font-size: 22px; font-weight: 800; }
.greeting > p { margin: 0 0 12px; color: var(--color-text-muted); font-size: 14px; }
.search { display: flex; align-items: center; gap: 10px; min-height: 54px; padding: 0 8px 0 15px; border: 1px solid var(--color-border); border-radius: 14px; background: var(--color-surface); box-shadow: 0 6px 18px rgb(23 76 59 / 6%); }
.search:focus-within { border-color: var(--color-primary); }
.search__icon { width: 21px; height: 21px; flex-shrink: 0; color: var(--color-primary); }
.search__input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--color-text); font: inherit; font-size: 15px; }
.search__input::placeholder { color: var(--color-text-muted); }
.search__clear { border: 0; background: transparent; color: var(--color-text-muted); font-size: 22px; cursor: pointer; }
.search__barcode { display: grid; flex-shrink: 0; place-items: center; width: 40px; height: 40px; border: 0; border-left: 1px solid var(--color-border); background: transparent; color: var(--color-primary); cursor: pointer; }
.search__barcode svg { width: 22px; height: 22px; }

/* Actions : carte scan + bandeau pharmacies */
.actions { display: grid; gap: 14px; }
.scan-card { position: relative; isolation: isolate; display: flex; min-height: 170px; flex-direction: column; align-items: flex-start; justify-content: flex-end; gap: 6px; overflow: hidden; padding: 20px 120px 20px 20px; border: 0; border-radius: 18px; color: #fff; text-align: left; cursor: pointer; transition: transform 160ms ease, box-shadow 160ms ease; }
.scan-card::before { content: ''; position: absolute; inset: -12px; z-index: -2; background: var(--scan-image) center / cover no-repeat; filter: blur(4px); transform: scale(1.05); }
.scan-card::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(105deg, rgb(8 121 70 / 92%), rgb(9 91 56 / 75%)); }
.scan-card:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgb(23 76 59 / 18%); }
.scan-card__title { font-size: 19px; font-weight: 800; }
.scan-card__hint { max-width: 300px; color: #d4ecdf; font-size: 14px; line-height: 1.4; }
.scan-card__cta { margin-top: 8px; padding: 9px 13px; border-radius: 9px; background: #fff; color: #087946; font-size: 13px; font-weight: 800; }
.prescription-paper { position: absolute; right: 20px; bottom: -6px; display: grid; width: 74px; height: 118px; padding: 9px 7px; transform: rotate(7deg); background: #f4f1e9; box-shadow: 0 5px 14px rgb(0 0 0 / 25%); color: #354038; }
.prescription-paper b { font-family: serif; font-size: 18px; }
.prescription-paper i { display: block; width: 42px; height: 2px; background: #89948a; }
.nearby-banner { display: flex; align-items: center; gap: 14px; min-height: 76px; padding: 14px 16px; border: 1px solid var(--color-border); border-radius: 16px; background: var(--color-surface); color: var(--color-text); text-align: left; cursor: pointer; transition: border-color 160ms ease, box-shadow 160ms ease; }
.nearby-banner:hover { border-color: var(--color-primary); box-shadow: 0 10px 22px rgb(23 76 59 / 10%); }
.nearby-banner__icon { display: grid; flex-shrink: 0; place-items: center; width: 46px; height: 46px; border-radius: 14px; background: var(--color-primary-light); color: var(--color-primary); }
.nearby-banner__icon svg { width: 24px; height: 24px; }
.nearby-banner__text { display: grid; flex: 1; gap: 3px; }
.nearby-banner__text strong { font-size: 15px; }
.nearby-banner__text small { color: var(--color-text-muted); font-size: 13px; }
.nearby-banner__chevron { color: var(--color-primary); font-size: 28px; line-height: 1; }

/* PC : carte scan et bandeau côte à côte, pleine largeur */
@media (min-width: 1080px) {
  .actions { grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); align-items: stretch; }
  .nearby-banner { flex-direction: column; align-items: flex-start; justify-content: flex-end; padding: 20px; }
  .nearby-banner__chevron { display: none; }
}

/* Petits téléphones */
@media (max-width: 420px) {
  .brand-city { display: none; }
  .auth-action { padding: 0 9px; font-size: 12px; }
  .scan-card { padding-right: 96px; }
  .prescription-paper { right: 10px; width: 62px; height: 100px; }
}
</style>
