<script setup>
import { onMounted, reactive, ref } from 'vue'
import { getParametresPublics, inscrirePharmacie } from '../../services/adminService'

const form = reactive({ pharmacie: '', telephone: '', quartier: '', adresse: '', responsable: '', email: '', password: '', password_confirmation: '' })
const ouvertes = ref(true)
const support = ref('')
const erreur = ref('')
const envoye = ref('')
const chargement = ref(false)

async function envoyer() {
  erreur.value = ''
  if (!form.pharmacie.trim() || !form.telephone.trim() || !form.responsable.trim() || !form.email.trim()) { erreur.value = 'Remplissez les champs obligatoires.'; return }
  if (form.password.length < 8) { erreur.value = 'Le mot de passe doit contenir au moins 8 caractères.'; return }
  if (form.password !== form.password_confirmation) { erreur.value = 'Les deux mots de passe ne correspondent pas.'; return }
  chargement.value = true
  try {
    envoye.value = (await inscrirePharmacie({ ...form, email: form.email.trim() })).message
  } catch (e) { erreur.value = e.message } finally { chargement.value = false }
}

onMounted(async () => {
  try {
    const p = await getParametresPublics()
    ouvertes.value = p.inscriptions_pharmacies?.valeur !== false
    support.value = p.telephone_support?.valeur || ''
  } catch { /* on laisse le formulaire ouvert : le serveur refusera si besoin */ }
})
</script>

<template>
  <main class="inscription">
    <section class="card">
      <RouterLink :to="{ name: 'pro-login' }" class="back">← Connexion pharmacie</RouterLink>
      <h1>Rejoindre Bikis Pro</h1>

      <div v-if="envoye" class="ok" role="status">
        <p>{{ envoye }}</p>
        <RouterLink :to="{ name: 'pro-login' }" class="submit">Retour à la connexion</RouterLink>
      </div>

      <p v-else-if="!ouvertes" class="error">Les inscriptions de nouvelles pharmacies sont fermées pour le moment.<template v-if="support"> Contactez le support Bikis au {{ support }}.</template></p>

      <form v-else novalidate @submit.prevent="envoyer">
        <p class="sub">Votre demande est vérifiée par l’équipe Bikis avant l’activation du compte.</p>
        <p v-if="erreur" class="error" role="alert">{{ erreur }}</p>

        <fieldset>
          <legend>La pharmacie</legend>
          <label>Nom de la pharmacie *<input v-model="form.pharmacie" type="text" maxlength="100" required /></label>
          <label>Téléphone *<input v-model="form.telephone" type="tel" inputmode="tel" maxlength="20" placeholder="06 000 00 00" required /></label>
          <label>Quartier<input v-model="form.quartier" type="text" maxlength="100" placeholder="Moungali, Poto-Poto…" /></label>
          <label>Adresse<input v-model="form.adresse" type="text" maxlength="255" /></label>
        </fieldset>

        <fieldset>
          <legend>Le compte</legend>
          <label>Nom du responsable *<input v-model="form.responsable" type="text" maxlength="100" autocomplete="name" required /></label>
          <label>Email professionnel *<input v-model="form.email" type="email" inputmode="email" autocomplete="username" required /></label>
          <label>Mot de passe * <small>(8 caractères minimum)</small><input v-model="form.password" type="password" autocomplete="new-password" required /></label>
          <label>Confirmez le mot de passe *<input v-model="form.password_confirmation" type="password" autocomplete="new-password" required /></label>
        </fieldset>

        <button type="submit" class="submit" :disabled="chargement">{{ chargement ? 'Envoi…' : 'Envoyer la demande' }}</button>
      </form>
    </section>
  </main>
</template>

<style scoped>
.inscription { display: grid; min-height: 100svh; place-items: center; padding: 24px 16px; background: var(--color-bg); color: var(--color-text); text-align: left; }
.card { display: grid; gap: 12px; width: min(100%, 520px); padding: 28px 24px; border: 1px solid var(--color-border); border-radius: 18px; background: var(--color-surface); }
.back { color: var(--color-primary); font-size: 14px; font-weight: 800; text-decoration: none; }
h1 { margin: 0; font-size: 24px; }
form { display: grid; gap: 14px; }
.sub { margin: 0; color: var(--color-text-muted); font-size: 14px; }
fieldset { display: grid; gap: 12px; margin: 0; padding: 0; border: 0; }
legend { margin-bottom: 8px; color: var(--color-primary); font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
label { display: grid; gap: 6px; font-size: 13px; font-weight: 800; }
label small { color: var(--color-text-muted); font-weight: 500; }
input { width: 100%; min-height: 48px; padding: 0 14px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-bg); color: var(--color-text); font: inherit; font-size: 16px; font-weight: 500; }
input:focus { outline: 2px solid var(--color-primary); outline-offset: 1px; }
.submit { display: grid; min-height: 50px; place-items: center; border: 0; border-radius: 10px; background: var(--color-primary); color: #fff; font: inherit; font-size: 16px; font-weight: 800; text-decoration: none; cursor: pointer; }
.submit:disabled { opacity: .6; cursor: wait; }
.error { margin: 0; padding: 12px 14px; border-radius: 10px; background: color-mix(in srgb, var(--color-danger) 12%, transparent); color: var(--color-danger); font-size: 14px; font-weight: 700; }
.ok { display: grid; gap: 14px; }
.ok p { margin: 0; padding: 12px 14px; border-radius: 10px; background: var(--color-primary-light); color: var(--color-primary); font-size: 14px; line-height: 1.45; }
</style>
