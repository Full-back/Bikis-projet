<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { useAuthStore } from '../stores/authStore'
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
</script>

<template>
  <main class="page">
    <div class="page__content">
      <div class="view-heading"><h1>Mon profil</h1><p>Gérez vos informations personnelles.</p></div>
      <section class="surface profile-card">
        <div class="profile-avatar">{{ auth.user?.name?.charAt(0) ?? 'E' }}</div>
        <strong>{{ auth.user?.name ?? 'Profil' }}</strong>
        <span>{{ auth.user?.email ?? 'Aucun email renseigné' }}</span>
        <span>{{ auth.user?.phone ?? 'Aucun téléphone renseigné' }}</span>
        <span>{{ auth.user?.date_naissance?.slice(0, 10) ?? 'Date de naissance non renseignée' }}</span>
      </section>
      <section v-if="isEditingProfile" class="surface profile-form-section">
        <form class="profile-form" @submit.prevent="saveProfile">
          <label>Nom complet<input v-model="profileForm.name" type="text" autocomplete="name" required /><small v-if="profileErrors.name" class="profile-error">{{ profileErrors.name }}</small></label>
          <label>Email<input v-model="profileForm.email" type="email" autocomplete="email" /><small v-if="profileErrors.email" class="profile-error">{{ profileErrors.email }}</small></label>
          <label>Téléphone<input v-model="profileForm.phone" type="tel" autocomplete="tel" /><small v-if="profileErrors.phone" class="profile-error">{{ profileErrors.phone }}</small></label>
          <label>Date de naissance<input v-model="profileForm.date_naissance" type="date" /><small v-if="profileErrors.date_naissance" class="profile-error">{{ profileErrors.date_naissance }}</small></label>
          <p v-if="profileErrors.general" class="profile-error" role="alert">{{ profileErrors.general }}</p>
          <div class="profile-form-actions"><button type="button" @click="isEditingProfile = false">Annuler</button><button class="profile-save" type="submit" :disabled="isSavingProfile">{{ isSavingProfile ? 'Enregistrement…' : 'Enregistrer' }}</button></div>
        </form>
      </section>
      <p v-if="profileMessage" class="profile-message" role="status">{{ profileMessage }}</p>
      <section class="surface settings">
        <button class="setting-link" type="button" @click="router.push({ name: 'profile-ordonnances' })"><span><strong>Mes ordonnances</strong><small>Historique de vos ordonnances</small></span><span v-if="ongoingPrescriptionCount" class="setting-pill">{{ ongoingPrescriptionCount }} en cours</span><b>›</b></button>
        <button v-if="auth.isPharmacien" class="setting-link" type="button" @click="router.push({ name: 'pro-dashboard' })"><span><strong>Espace pharmacie</strong><small>Demandes, stocks et informations de l’officine</small></span><b>›</b></button>
        <button class="setting-link" type="button" @click="router.push({ name: 'reminder' })"><span><strong>Rappels de prise</strong><small>Vos traitements et heures de prise</small></span><b>›</b></button>
        <button class="setting-link" type="button" @click="router.push({ name: 'reservations' })"><span><strong>Mes réservations</strong><small>Suivez vos demandes en pharmacie</small></span><span v-if="reservations.readyCount" class="setting-pill">{{ reservations.readyCount }} prête{{ reservations.readyCount === 1 ? '' : 's' }}</span><b>›</b></button>
        <button type="button" @click="isEditingProfile = !isEditingProfile">Mes informations <b>›</b></button>
        <button type="button">Notifications <b>›</b></button>
        <button type="button">Aide et assistance <b>›</b></button>
      </section>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.profile-card { display: grid; justify-items: center; gap: 5px; padding: 25px; margin-bottom: 14px; }.profile-avatar { display: grid; place-items: center; width: 64px; height: 64px; margin-bottom: 5px; border-radius: 50%; background: #d29a64; color: white; font-size: 24px; font-weight: 800; }.profile-card strong { font-size: 18px; }.profile-card span { color: var(--color-text-muted); font-size: 12px; }.settings { overflow: hidden; }.settings button { display: flex; min-height: 60px; align-items: center; justify-content: space-between; gap: 10px; width: 100%; padding: 12px 16px; border: 0; border-bottom: 1px solid var(--color-border); background: transparent; color: var(--color-text); text-align: left; font-size: 12px; cursor: pointer; }.settings button:last-child { border-bottom: 0; }.settings button.setting-link > span:first-child { display: grid; flex: 1; gap: 4px; }.settings button.setting-link strong { color: var(--color-text); font-size: 13px; }.settings button.setting-link small { color: var(--color-text-muted); font-size: 11px; }.settings b { color: var(--color-text-muted); font-size: 18px; }.setting-pill { flex: 0 0 auto; padding: 5px 8px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: 10px; font-weight: 800; }
.profile-form-section { margin-bottom: 14px; padding: 18px; }.profile-form { display: grid; gap: 13px; }.profile-form label { display: grid; gap: 6px; color: var(--color-text); font-size: 12px; font-weight: 700; }.profile-form input { width: 100%; min-height: 42px; padding: 10px 12px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-bg); color: var(--color-text); font: inherit; }.profile-error { color: var(--color-danger); font-size: 11px; }.profile-form-actions { display: flex; justify-content: flex-end; gap: 8px; }.profile-form-actions button { min-height: 40px; padding: 8px 13px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-surface); color: var(--color-text); font: inherit; cursor: pointer; }.profile-form-actions .profile-save { border-color: var(--color-primary); background: var(--color-primary); color: white; }.profile-form-actions button:disabled { opacity: .6; cursor: not-allowed; }.profile-message { color: var(--color-primary); font-size: 12px; text-align: center; }
</style>