<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import BanniereInstallation from '../components/BanniereInstallation.vue'
import ChangerMotDePasse from '../components/ChangerMotDePasse.vue'
import { useAuthStore } from '../stores/authStore'
import { useTheme } from '../composables/useTheme'
import { getOrdonnances } from '../services/ordonnancesService'
import { useReservationsStore } from '../stores/reservationsStore'

const router = useRouter()
const auth = useAuthStore()
const reservations = useReservationsStore()
const isEditingProfile = ref(false)
const isSavingProfile = ref(false)
const profileMessage = ref('')
const profileErrors = reactive({ name: '', email: '', phone: '', date_naissance: '', general: '' })
const profileForm = reactive({ name: '', email: '', phone: '', date_naissance: '' })
// Nombre d'ordonnances "en cours" (badge) — sans bloquer la page si l'API échoue
const ongoingPrescriptionCount = ref(0)

// Apparence : clair, sombre ou comme le téléphone
const theme = useTheme()
const optionsTheme = [
  { valeur: 'clair', label: 'Clair', icone: '☀️', aide: 'Fond clair' },
  { valeur: 'sombre', label: 'Sombre', icone: '🌙', aide: 'Repose les yeux' },
  { valeur: 'systeme', label: 'Auto', icone: '📱', aide: 'Comme le téléphone' },
]

// Déconnexion : confirmation, puis retour à l'accueil
const confirmerDeconnexion = ref(false)
const deconnexionEnCours = ref(false)

// Initiales : "Daniel Ngoma" -> "DN"
const initiales = computed(() => (auth.user?.name ?? '')
  .split(/\s+/).filter(Boolean).slice(0, 2).map((m) => m[0].toUpperCase()).join('') || 'B')
const membreDepuis = computed(() => {
  const d = auth.user?.created_at ? new Date(auth.user.created_at) : null
  return d ? d.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' }) : ''
})

onMounted(async () => {
  try {
    ongoingPrescriptionCount.value = (await getOrdonnances()).filter((prescription) => prescription.statut === 'en_cours').length
  } catch {
    ongoingPrescriptionCount.value = 0
  }
})

watch(() => auth.user, (user) => {
  profileForm.name = user?.name ?? ''
  profileForm.email = user?.email ?? ''
  profileForm.phone = user?.phone ?? ''
  profileForm.date_naissance = user?.date_naissance?.slice(0, 10) ?? ''
}, { immediate: true })

function clearProfileErrors() {
  Object.keys(profileErrors).forEach((key) => { profileErrors[key] = '' })
}

async function saveProfile() {
  clearProfileErrors()
  profileMessage.value = ''
  isSavingProfile.value = true
  try {
    await auth.updateProfile({
      name: profileForm.name.trim(),
      email: profileForm.email.trim() || null,
      phone: profileForm.phone.trim() || null,
      date_naissance: profileForm.date_naissance || null,
    })
    profileMessage.value = 'Vos informations ont été mises à jour.'
    isEditingProfile.value = false
  } catch (err) {
    const validationErrors = err.response?.status === 422 ? err.response.data.errors ?? {} : {}
    Object.entries(validationErrors).forEach(([field, messages]) => {
      if (field in profileErrors) profileErrors[field] = messages?.[0] ?? 'Valeur invalide.'
    })
    if (!Object.keys(validationErrors).length) {
      profileErrors.general = 'Impossible de mettre à jour votre profil. Réessayez.'
    }
  } finally {
    isSavingProfile.value = false
  }
}

async function seDeconnecter() {
  deconnexionEnCours.value = true
  try {
    await auth.logout() // ferme la session côté serveur ET sur l'appareil (même hors ligne)
  } catch {
    // Serveur injoignable : la session locale est quand même fermée par logout()
  } finally {
    deconnexionEnCours.value = false
    confirmerDeconnexion.value = false
    router.replace({ name: 'home' })
  }
}
</script>

<template>
  <main class="page">
    <div class="page__content">
      <!-- En-tête du profil -->
      <section class="hero">
        <div class="hero__avatar" aria-hidden="true">{{ initiales }}</div>
        <div class="hero__texte">
          <h1>{{ auth.user?.name ?? 'Mon profil' }}</h1>
          <p>{{ auth.user?.email || auth.user?.phone || 'Aucun contact renseigné' }}</p>
          <span v-if="membreDepuis" class="hero__depuis">Membre depuis {{ membreDepuis }}</span>
        </div>
        <button type="button" class="hero__modifier" @click="isEditingProfile = !isEditingProfile">
          {{ isEditingProfile ? 'Fermer' : 'Modifier' }}
        </button>
      </section>

      <!-- Raccourcis chiffrés -->
      <div class="stats">
        <button type="button" class="surface cliquable stat" @click="router.push({ name: 'reservations' })">
          <strong>{{ reservations.readyCount }}</strong><span>prête{{ reservations.readyCount === 1 ? '' : 's' }} à retirer</span>
        </button>
        <button type="button" class="surface cliquable stat" @click="router.push({ name: 'profile-ordonnances' })">
          <strong>{{ ongoingPrescriptionCount }}</strong><span>ordonnance{{ ongoingPrescriptionCount === 1 ? '' : 's' }} en cours</span>
        </button>
      </div>

      <!-- Modification des informations -->
      <section v-if="isEditingProfile" class="surface bloc">
        <h2 class="bloc__titre">Mes informations</h2>
        <form class="profile-form" @submit.prevent="saveProfile">
          <label>Nom complet<input v-model="profileForm.name" type="text" autocomplete="name" required /><small v-if="profileErrors.name" class="profile-error">{{ profileErrors.name }}</small></label>
          <label>Email<input v-model="profileForm.email" type="email" autocomplete="email" /><small v-if="profileErrors.email" class="profile-error">{{ profileErrors.email }}</small></label>
          <label>Téléphone<input v-model="profileForm.phone" type="tel" autocomplete="tel" /><small v-if="profileErrors.phone" class="profile-error">{{ profileErrors.phone }}</small></label>
          <label>Date de naissance<input v-model="profileForm.date_naissance" type="date" /><small v-if="profileErrors.date_naissance" class="profile-error">{{ profileErrors.date_naissance }}</small></label>
          <p v-if="profileErrors.general" class="profile-error" role="alert">{{ profileErrors.general }}</p>
          <div class="profile-form-actions">
            <button type="button" class="btn btn--fantome" @click="isEditingProfile = false">Annuler</button>
            <button type="submit" class="btn btn--primaire" :disabled="isSavingProfile">{{ isSavingProfile ? 'Enregistrement…' : 'Enregistrer' }}</button>
          </div>
        </form>
      </section>
      <p v-if="profileMessage" class="profile-message" role="status">{{ profileMessage }}</p>

      <!-- Ma santé -->
      <h2 class="section-titre">Ma santé</h2>
      <section class="surface liste">
        <button class="ligne" type="button" @click="router.push({ name: 'profile-ordonnances' })">
          <span class="ligne__icone" aria-hidden="true">📄</span>
          <span class="ligne__texte"><strong>Mes ordonnances</strong><small>Historique de vos ordonnances</small></span>
          <span v-if="ongoingPrescriptionCount" class="chip">{{ ongoingPrescriptionCount }} en cours</span>
          <b aria-hidden="true">›</b>
        </button>
        <button class="ligne" type="button" @click="router.push({ name: 'reminder' })">
          <span class="ligne__icone" aria-hidden="true">⏰</span>
          <span class="ligne__texte"><strong>Rappels de prise</strong><small>Vos traitements et heures de prise</small></span>
          <b aria-hidden="true">›</b>
        </button>
        <button class="ligne" type="button" @click="router.push({ name: 'reservations' })">
          <span class="ligne__icone" aria-hidden="true">🛍️</span>
          <span class="ligne__texte"><strong>Mes réservations</strong><small>Suivez vos demandes en pharmacie</small></span>
          <span v-if="reservations.readyCount" class="chip chip--accent">{{ reservations.readyCount }} prête{{ reservations.readyCount === 1 ? '' : 's' }}</span>
          <b aria-hidden="true">›</b>
        </button>
      </section>

      <!-- Apparence -->
      <h2 class="section-titre">Apparence</h2>
      <section class="surface theme-choix" role="radiogroup" aria-label="Thème de l’application">
        <button
          v-for="option in optionsTheme" :key="option.valeur" type="button" role="radio"
          class="theme-choix__option" :class="{ 'theme-choix__option--actif': theme.choix.value === option.valeur }"
          :aria-checked="theme.choix.value === option.valeur" @click="theme.choisir(option.valeur)"
        >
          <span class="theme-choix__icone" aria-hidden="true">{{ option.icone }}</span>
          <strong>{{ option.label }}</strong>
          <small>{{ option.aide }}</small>
        </button>
      </section>

      <!-- Compte et sécurité -->
      <h2 class="section-titre">Compte et sécurité</h2>
      <ChangerMotDePasse />
      <BanniereInstallation toujours />

      <!-- Déconnexion -->
      <button type="button" class="btn btn--danger btn--plein deconnexion" @click="confirmerDeconnexion = true">
        Se déconnecter
      </button>
      <p class="version">BiKiS · Votre santé au prix juste</p>
    </div>

    <!-- Confirmation de déconnexion -->
    <div v-if="confirmerDeconnexion" class="modal" role="dialog" aria-modal="true" aria-labelledby="titre-deconnexion" @click.self="confirmerDeconnexion = false">
      <div class="modal__boite">
        <h2 id="titre-deconnexion">Se déconnecter ?</h2>
        <p>Vos réservations et ordonnances restent enregistrées. Il suffira de vous reconnecter pour les retrouver.</p>
        <div class="modal__actions">
          <button type="button" class="btn btn--fantome" :disabled="deconnexionEnCours" @click="confirmerDeconnexion = false">Annuler</button>
          <button type="button" class="btn btn--danger" :disabled="deconnexionEnCours" @click="seDeconnecter">
            {{ deconnexionEnCours ? 'Déconnexion…' : 'Se déconnecter' }}
          </button>
        </div>
      </div>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
/* En-tête */
.hero { position: relative; display: flex; align-items: center; gap: 16px; margin-bottom: 14px; padding: 22px 20px; overflow: hidden; border-radius: 22px; background: var(--degrade-marque); color: #fff; box-shadow: 0 10px 30px rgb(31 92 76 / 28%); }
.hero::after { content: ''; position: absolute; right: -40px; bottom: -60px; width: 180px; height: 180px; border-radius: 50%; background: rgb(255 255 255 / 8%); pointer-events: none; }
.hero__avatar { display: grid; flex-shrink: 0; place-items: center; width: 64px; height: 64px; border: 3px solid rgb(255 255 255 / 35%); border-radius: 50%; background: var(--color-accent); color: #2a1a00; font-size: 22px; font-weight: 800; }
.hero__texte { display: grid; flex: 1; gap: 2px; min-width: 0; }
.hero__texte h1 { margin: 0; overflow: hidden; font-size: 20px; font-weight: 800; text-overflow: ellipsis; white-space: nowrap; }
.hero__texte p { margin: 0; overflow: hidden; opacity: .85; font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
.hero__depuis { margin-top: 4px; opacity: .7; font-size: 11px; }
.hero__modifier { z-index: 1; flex-shrink: 0; min-height: 36px; padding: 0 14px; border: 1px solid rgb(255 255 255 / 40%); border-radius: 999px; background: rgb(255 255 255 / 12%); color: #fff; font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
.hero__modifier:hover { background: rgb(255 255 255 / 22%); }

/* Chiffres */
.stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px; }
.stat { display: grid; gap: 2px; padding: 14px 16px; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; }
.stat strong { color: var(--color-primary); font-size: 24px; font-weight: 800; }
.stat span { color: var(--color-text-muted); font-size: 12px; }

/* Sections */
.section-titre { margin: 22px 4px 8px; color: var(--color-text-muted); font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.liste { overflow: hidden; }
.ligne { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 64px; padding: 12px 16px; border: 0; border-bottom: 1px solid var(--bord-doux); background: transparent; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; transition: background .15s; }
.ligne:last-child { border-bottom: 0; }
.ligne:hover { background: rgb(31 92 76 / 5%); }
.ligne__icone { display: grid; flex-shrink: 0; place-items: center; width: 38px; height: 38px; border-radius: 12px; background: var(--color-primary-light); font-size: 18px; }
.ligne__texte { display: grid; flex: 1; gap: 2px; min-width: 0; }
.ligne__texte strong { font-size: 14px; }
.ligne__texte small { color: var(--color-text-muted); font-size: 12px; }
.ligne b { color: var(--color-text-muted); font-size: 20px; }

/* Apparence */
.theme-choix { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 8px; }
.theme-choix__option { display: grid; justify-items: center; gap: 2px; padding: 12px 6px; border: 2px solid transparent; border-radius: 14px; background: transparent; color: var(--color-text); font: inherit; cursor: pointer; transition: background .15s, border-color .15s; }
.theme-choix__option:hover { background: rgb(127 127 127 / 8%); }
.theme-choix__option--actif { border-color: var(--color-primary); background: var(--color-primary-light); }
.theme-choix__icone { font-size: 22px; }
.theme-choix__option strong { font-size: 14px; }
.theme-choix__option small { color: var(--color-text-muted); font-size: 11px; text-align: center; }

/* Formulaire */
.bloc { margin-bottom: 14px; padding: 18px; }
.bloc__titre { margin: 0 0 12px; font-size: 16px; }
.profile-form { display: grid; gap: 13px; }
.profile-form label { display: grid; gap: 6px; color: var(--color-text); font-size: 13px; font-weight: 700; }
.profile-form input { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--bord-doux); border-radius: 12px; background: var(--color-bg); color: var(--color-text); font: inherit; }
.profile-error { color: var(--color-danger); font-size: 12px; }
.profile-form-actions { display: flex; justify-content: flex-end; gap: 8px; }
.profile-message { margin: 0 0 12px; color: var(--color-primary); font-size: 13px; font-weight: 700; text-align: center; }

/* Déconnexion */
.deconnexion { margin-top: 22px; }
.version { margin: 14px 0 0; color: var(--color-text-muted); font-size: 11px; text-align: center; }
.modal { position: fixed; inset: 0; z-index: 70; display: grid; align-items: end; justify-items: center; padding: 16px; background: rgb(0 0 0 / 45%); animation: bikis-apparition .18s ease-out; }
.modal__boite { display: grid; gap: 12px; width: min(100%, 420px); padding: 22px 20px; border-radius: 20px; background: var(--color-surface); color: var(--color-text); box-shadow: var(--ombre-forte); }
.modal__boite h2 { margin: 0; font-size: 18px; }
.modal__boite p { margin: 0; color: var(--color-text-muted); font-size: 14px; line-height: 1.45; }
.modal__actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 4px; }
@media (min-width: 640px) { .modal { align-items: center; } }
</style>
