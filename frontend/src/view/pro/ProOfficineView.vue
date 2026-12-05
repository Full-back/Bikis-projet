<script setup>
import { inject, onMounted, reactive, ref } from 'vue'
import { getOfficine, majOfficine } from '../../services/proService'
import { useAuthStore } from '../../stores/authStore'
import ProNotifications from './ProNotifications.vue'
import ChangerMotDePasse from '../../components/ChangerMotDePasse.vue'

const auth = useAuthStore()
const { officine } = inject('pro')

const form = reactive({
  nom: '', telephone: '', adresse: '', quartier: '', repere: '',
  est_de_garde: false, latitude: null, longitude: null,
})
// Horaires des 7 jours : { jour, nom, ouvert, ouverture, fermeture }
const horaires = ref([])
const profil = reactive({ name: '', email: '', phone: '' })
const etat = ref('loading')
const erreur = ref('')
const message = ref('')
const erreurProfil = ref('')
const messageProfil = ref('')
const occupe = ref(false)
const localisation = ref(false)

function remplir(o) {
  Object.assign(form, {
    nom: o.nom ?? '', telephone: o.telephone ?? '', adresse: o.adresse ?? '', quartier: o.quartier ?? '', repere: o.repere ?? '',
    est_de_garde: !!o.estDeGarde,
    latitude: o.latitude, longitude: o.longitude,
  })
  horaires.value = (o.horaires ?? []).map((j) => ({
    jour: j.jour, nom: j.nom, ouvert: !!j.ouverture,
    ouverture: j.ouverture ?? '08:00', fermeture: j.fermeture ?? '20:00',
  }))
}

// Recopie les horaires du lundi sur les autres jours ouverts (gain de temps)
function copierLundi() {
  const lundi = horaires.value[0]
  horaires.value.slice(1).forEach((j) => { if (j.ouvert) Object.assign(j, { ouverture: lundi.ouverture, fermeture: lundi.fermeture }) })
}
const passeMinuit = (j) => j.ouvert && j.ouverture && j.fermeture && j.fermeture < j.ouverture

async function charger() {
  etat.value = 'loading'
  try {
    remplir(await getOfficine())
    etat.value = 'ready'
  } catch (e) {
    erreur.value = e.message
    etat.value = 'error'
  }
}

async function enregistrer() {
  erreur.value = ''
  message.value = ''
  if (!form.nom.trim()) { erreur.value = 'Le nom de la pharmacie est obligatoire.'; return }
  const incomplet = horaires.value.find((j) => j.ouvert && (!j.ouverture || !j.fermeture || j.ouverture === j.fermeture))
  if (incomplet) { erreur.value = `${incomplet.nom} : indiquez une heure d’ouverture et une heure de fermeture différentes.`; return }
  occupe.value = true
  try {
    const maj = await majOfficine({
      ...form,
      nom: form.nom.trim(),
      horaires: horaires.value.map((j) => ({ jour: j.jour, ouverture: j.ouvert ? j.ouverture : null, fermeture: j.ouvert ? j.fermeture : null })),
    })
    remplir(maj)
    officine.value = maj // met à jour le nom dans le menu
    message.value = 'Informations enregistrées. Elles sont visibles par les clients.'
  } catch (e) {
    erreur.value = e.message
  } finally {
    occupe.value = false
  }
}

// Position GPS de l'officine (à faire une fois, depuis la pharmacie)
function utiliserMaPosition() {
  if (!navigator.geolocation) { erreur.value = 'La géolocalisation n’est pas disponible sur cet appareil.'; return }
  localisation.value = true
  navigator.geolocation.getCurrentPosition(
    ({ coords }) => {
      form.latitude = Number(coords.latitude.toFixed(7))
      form.longitude = Number(coords.longitude.toFixed(7))
      localisation.value = false
      message.value = 'Position récupérée : pensez à enregistrer.'
    },
    () => { localisation.value = false; erreur.value = 'Position refusée ou indisponible.' },
    { enableHighAccuracy: true, timeout: 10000 },
  )
}

async function enregistrerProfil() {
  erreurProfil.value = ''
  messageProfil.value = ''
  try {
    await auth.updateProfile({ name: profil.name.trim(), email: profil.email.trim() || null, phone: profil.phone.trim() || null })
    messageProfil.value = 'Profil enregistré.'
  } catch (e) {
    erreurProfil.value = e.response?.data?.errors ? Object.values(e.response.data.errors).flat()[0] : 'Impossible d’enregistrer le profil.'
  }
}

onMounted(() => {
  charger()
  Object.assign(profil, { name: auth.user?.name ?? '', email: auth.user?.email ?? '', phone: auth.user?.phone ?? '' })
})
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Mon officine</h1>
        <p>Ces informations apparaissent sur la fiche de votre pharmacie dans Bikis.</p>
      </div>
    </header>

    <div v-if="etat === 'loading'" class="pro-card pro-skeleton" aria-busy="true"></div>
    <div v-else-if="etat === 'error'" class="pro-card"><p class="pro-error" role="alert">{{ erreur }}</p><button type="button" class="pro-btn" @click="charger">Réessayer</button></div>

    <div v-else class="layout">
      <form class="pro-card form" @submit.prevent="enregistrer">
        <h2>Pharmacie</h2>
        <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
        <p v-if="message" class="pro-success" role="status">{{ message }}</p>

        <label class="pro-label">Nom de la pharmacie<input v-model="form.nom" class="pro-input" type="text" maxlength="120" required /></label>
        <label class="pro-label">Téléphone<input v-model="form.telephone" class="pro-input" type="tel" maxlength="30" placeholder="+242 06 000 00 00" /></label>
        <label class="pro-label">Adresse<input v-model="form.adresse" class="pro-input" type="text" maxlength="200" /></label>
        <div class="two">
          <label class="pro-label">Quartier<input v-model="form.quartier" class="pro-input" type="text" maxlength="80" /></label>
          <label class="pro-label">Point de repère<input v-model="form.repere" class="pro-input" type="text" maxlength="200" placeholder="Ex : face au marché Total" /></label>
        </div>

        <fieldset>
          <legend>Horaires d’ouverture</legend>
          <div class="jours">
            <div v-for="j in horaires" :key="j.jour" class="jour" :class="{ ferme: !j.ouvert }">
              <label class="jour-nom"><input v-model="j.ouvert" type="checkbox" :aria-label="`${j.nom} ouvert`" /> {{ j.nom }}</label>
              <template v-if="j.ouvert">
                <input v-model="j.ouverture" class="pro-input heure" type="time" :aria-label="`${j.nom} : ouverture`" />
                <span aria-hidden="true">→</span>
                <input v-model="j.fermeture" class="pro-input heure" type="time" :aria-label="`${j.nom} : fermeture`" />
                <small v-if="passeMinuit(j)" class="nuit">jusqu’au lendemain</small>
              </template>
              <span v-else class="muted">Fermé</span>
            </div>
          </div>
          <button type="button" class="pro-btn pro-btn--ghost pro-btn--small copier" @click="copierLundi">Appliquer les horaires du lundi aux autres jours ouverts</button>
          <label class="toggle"><input v-model="form.est_de_garde" type="checkbox" /> <span><strong>Pharmacie de garde</strong><small>Affichée comme ouverte 24 h/24 et dans le filtre « De garde ».</small></span></label>
        </fieldset>

        <fieldset>
          <legend>Position sur la carte</legend>
          <p class="muted">{{ form.latitude && form.longitude ? `${form.latitude}, ${form.longitude}` : 'Non renseignée : les clients ne voient pas la distance.' }}</p>
          <button type="button" class="pro-btn pro-btn--ghost pro-btn--small" :disabled="localisation" @click="utiliserMaPosition">{{ localisation ? 'Localisation…' : 'Utiliser ma position actuelle' }}</button>
        </fieldset>

        <button type="submit" class="pro-btn" :disabled="occupe">{{ occupe ? 'Enregistrement…' : 'Enregistrer' }}</button>
      </form>

      <div class="colonne">
      <ProNotifications />
      <ChangerMotDePasse />
      <form class="pro-card form" @submit.prevent="enregistrerProfil">
        <h2>Mon compte</h2>
        <p v-if="erreurProfil" class="pro-error" role="alert">{{ erreurProfil }}</p>
        <p v-if="messageProfil" class="pro-success" role="status">{{ messageProfil }}</p>
        <label class="pro-label">Nom du responsable<input v-model="profil.name" class="pro-input" type="text" maxlength="255" required /></label>
        <label class="pro-label">Email de connexion<input v-model="profil.email" class="pro-input" type="email" /></label>
        <label class="pro-label">Téléphone<input v-model="profil.phone" class="pro-input" type="tel" /></label>
        <button type="submit" class="pro-btn pro-btn--ghost">Enregistrer le profil</button>
      </form>
      </div>
    </div>
  </section>
</template>

<style scoped>
.layout { display: grid; gap: 16px; }
.colonne { display: grid; gap: 16px; align-content: start; }
.form { display: grid; gap: 14px; align-content: start; }
.form fieldset { display: grid; gap: 10px; margin: 0; padding: 0; border: 0; }
.form legend { margin-bottom: 8px; color: var(--color-text); font-size: 14px; font-weight: 800; }
.two { display: grid; gap: 12px; }
.toggle { display: flex; align-items: flex-start; gap: 10px; cursor: pointer; }
.toggle input { width: 20px; height: 20px; margin-top: 2px; accent-color: var(--color-primary); }
.toggle span { display: grid; gap: 2px; }
.toggle small, .muted { margin: 0; color: var(--color-text-muted); font-size: 12px; }
.jours { display: grid; gap: 6px; }
.jour { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-height: 48px; padding: 4px 0; border-bottom: 1px solid var(--color-border); }
.jour-nom { display: flex; align-items: center; gap: 8px; width: 120px; font-size: 14px; font-weight: 800; cursor: pointer; }
.jour-nom input { width: 18px; height: 18px; accent-color: var(--color-primary); }
.jour.ferme .jour-nom { color: var(--color-text-muted); }
.heure { width: 120px; min-height: 40px; }
.nuit { color: var(--color-text-muted); font-size: 12px; }
.copier { justify-self: start; }
@media (min-width: 700px) { .two { grid-template-columns: 1fr 1fr; } }
@media (min-width: 1100px) { .layout { grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); align-items: start; } }
</style>
