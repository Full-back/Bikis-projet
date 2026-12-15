<script setup>
import { reactive, ref } from 'vue'
import api from '../services/api'
import { useAuthStore } from '../stores/authStore'

const auth = useAuthStore()
const ouvert = ref(false)
const envoi = ref(false)
const message = ref('')
const form = reactive({ actuel: '', password: '', password_confirmation: '' })
const erreurs = reactive({ actuel: '', password: '', general: '' })
const minimum = () => (auth.user?.role === 'admin' ? 10 : 8)

async function enregistrer() {
  Object.keys(erreurs).forEach((k) => { erreurs[k] = '' })
  message.value = ''
  envoi.value = true
  try {
    const { data } = await api.put('/me/password', form)
    message.value = data.message
    Object.keys(form).forEach((k) => { form[k] = '' })
    ouvert.value = false
  } catch (err) {
    const e = err.response?.status === 422 ? err.response.data.errors ?? {} : {}
    erreurs.actuel = e.actuel?.[0] ?? ''
    erreurs.password = e.password?.[0] ?? ''
    if (!erreurs.actuel && !erreurs.password) {
      erreurs.general = err.response?.status === 429 ? 'Trop d’essais. Patientez quelques minutes.' : 'Modification impossible. Réessayez.'
    }
  } finally {
    envoi.value = false
  }
}
</script>

<template>
  <section class="mdp">
    <button type="button" class="mdp__ouvrir" :aria-expanded="ouvert" @click="ouvert = !ouvert">
      <span><strong>Mot de passe</strong><small>Changer votre mot de passe</small></span><b>›</b>
    </button>
    <form v-if="ouvert" class="mdp__form" @submit.prevent="enregistrer">
      <label>Mot de passe actuel
        <input v-model="form.actuel" type="password" autocomplete="current-password" required />
        <small v-if="erreurs.actuel" class="mdp__erreur">{{ erreurs.actuel }}</small>
      </label>
      <label>Nouveau mot de passe ({{ minimum() }} caractères minimum)
        <input v-model="form.password" type="password" autocomplete="new-password" :minlength="minimum()" required />
        <small v-if="erreurs.password" class="mdp__erreur">{{ erreurs.password }}</small>
      </label>
      <label>Confirmez le nouveau mot de passe
        <input v-model="form.password_confirmation" type="password" autocomplete="new-password" required />
      </label>
      <p v-if="erreurs.general" class="mdp__erreur" role="alert">{{ erreurs.general }}</p>
      <button type="submit" class="mdp__valider" :disabled="envoi">{{ envoi ? 'Enregistrement…' : 'Changer le mot de passe' }}</button>
    </form>
    <p v-if="message" class="mdp__ok" role="status">{{ message }}</p>
  </section>
</template>

<style scoped>
.mdp { display: grid; gap: 10px; margin: 0 0 16px; padding: 12px 14px; border: 1px solid var(--color-border); border-radius: 16px; background: var(--color-surface); }
.mdp__ouvrir { display: flex; align-items: center; justify-content: space-between; width: 100%; padding: 0; border: 0; background: none; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; }
.mdp__ouvrir span { display: grid; gap: 2px; }
.mdp__ouvrir small { color: var(--color-text-muted); font-size: 12px; }
.mdp__form { display: grid; gap: 10px; }
.mdp__form label { display: grid; gap: 4px; font-size: 13px; font-weight: 700; color: var(--color-text); }
.mdp__form input { min-height: 42px; padding: 0 12px; border: 1px solid var(--color-border); border-radius: 10px; font: inherit; }
.mdp__valider { min-height: 42px; border: 0; border-radius: 10px; background: var(--color-primary); color: #fff; font: inherit; font-weight: 800; cursor: pointer; }
.mdp__erreur { margin: 0; color: var(--color-danger); font-size: 12px; font-weight: 600; }
.mdp__ok { margin: 0; color: var(--color-primary); font-size: 13px; font-weight: 700; }
</style>
