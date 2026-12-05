<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const email = ref('')
const password = ref('')
const voirMotDePasse = ref(false)
const erreur = ref('')
const chargement = ref(false)

// Retour vers la page /pro demandée (uniquement dans l'espace pro)
function destination() {
  const r = route.query.redirect
  return typeof r === 'string' && /^\/pro(\/|$)/.test(r) && !r.startsWith('/pro/connexion') ? r : { name: 'pro-dashboard' }
}

async function connexion() {
  erreur.value = ''
  if (!email.value.trim() || !password.value) { erreur.value = 'Saisissez votre email et votre mot de passe.'; return }
  chargement.value = true
  try {
    await auth.loginPro(email.value.trim(), password.value)
    router.replace(destination())
  } catch (e) {
    if (!e.response) erreur.value = 'Impossible de joindre le serveur. Vérifiez votre connexion.'
    else if (e.response.status === 429) erreur.value = 'Trop de tentatives. Patientez une minute avant de réessayer.'
    else if (e.response.status === 422) erreur.value = e.response.data.errors?.email?.[0] ?? 'Identifiants incorrects.'
    else erreur.value = 'Une erreur est survenue. Réessayez.'
  } finally {
    chargement.value = false
  }
}

// Déjà connecté en tant que pharmacien : directement au tableau de bord
onMounted(async () => {
  if (auth.isAuthenticated && !auth.user) await auth.fetchMe()
  if (auth.isPharmacien) router.replace(destination())
})
</script>

<template>
  <main class="pro-login">
    <section class="panel" aria-hidden="true">
      <img src="/images/bikis-logo-192x192.png" alt="" width="64" height="64" />
      <h2>Bikis Pro</h2>
      <p>L’espace des pharmacies partenaires : demandes de réservation, stocks et informations de votre officine.</p>
      <ul>
        <li>Recevez les réservations des patients de Brazzaville</li>
        <li>Mettez vos stocks et vos prix à jour en temps réel</li>
        <li>Validez les retraits avec le code du client</li>
      </ul>
    </section>

    <section class="form-zone">
      <form class="card" novalidate @submit.prevent="connexion">
        <div class="brand-mobile">
          <img src="/images/bikis-logo-192x192.png" alt="" width="44" height="44" />
          <strong>Bikis Pro</strong>
        </div>
        <h1>Connexion pharmacie</h1>
        <p class="sub">Réservé aux pharmacies partenaires.</p>

        <p v-if="erreur" class="error" role="alert">{{ erreur }}</p>

        <label>Email professionnel
          <input v-model="email" type="email" autocomplete="username" inputmode="email" placeholder="contact@pharmacie.cg" required />
        </label>
        <label>Mot de passe
          <span class="password">
            <input v-model="password" :type="voirMotDePasse ? 'text' : 'password'" autocomplete="current-password" required />
            <button type="button" :aria-label="voirMotDePasse ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="voirMotDePasse = !voirMotDePasse">{{ voirMotDePasse ? 'Masquer' : 'Afficher' }}</button>
          </span>
        </label>

        <button type="submit" class="submit" :disabled="chargement">{{ chargement ? 'Connexion…' : 'Se connecter' }}</button>

        <p class="help">Pas encore de compte ? <RouterLink :to="{ name: 'pro-inscription' }">Inscrire ma pharmacie</RouterLink> — l’équipe Bikis valide chaque demande.</p>
      </form>
    </section>
  </main>
</template>

<style scoped>
.pro-login { display: grid; min-height: 100svh; background: var(--color-bg); color: var(--color-text); text-align: left; }
.panel { display: none; }
.form-zone { display: grid; place-items: center; padding: 24px 16px; }
.card { display: grid; gap: 14px; width: min(100%, 400px); padding: 28px 24px; border: 1px solid var(--color-border); border-radius: 18px; background: var(--color-surface); }
.brand-mobile { display: flex; align-items: center; gap: 10px; color: var(--color-primary); font-size: 18px; }
.brand-mobile img { border-radius: 12px; }
h1 { margin: 6px 0 0; font-size: 24px; }
.sub { margin: -8px 0 4px; color: var(--color-text-muted); font-size: 14px; }
label { display: grid; gap: 6px; font-size: 13px; font-weight: 800; }
input { width: 100%; min-height: 48px; padding: 0 14px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-bg); color: var(--color-text); font: inherit; font-size: 16px; font-weight: 500; }
input:focus { outline: 2px solid var(--color-primary); outline-offset: 1px; }
.password { position: relative; display: block; }
.password input { padding-right: 84px; }
.password button { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); min-height: 36px; padding: 0 8px; border: 0; background: none; color: var(--color-primary); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
.submit { min-height: 50px; margin-top: 4px; border: 0; border-radius: 10px; background: var(--color-primary); color: #fff; font: inherit; font-size: 16px; font-weight: 800; cursor: pointer; }
.submit:disabled { opacity: .6; cursor: wait; }
.error { margin: 0; padding: 12px 14px; border-radius: 10px; background: color-mix(in srgb, var(--color-danger) 12%, transparent); color: var(--color-danger); font-size: 14px; font-weight: 700; }
.help { margin: 4px 0 0; color: var(--color-text-muted); font-size: 13px; line-height: 1.45; }

/* PC : panneau de présentation vert à gauche, formulaire à droite */
@media (min-width: 900px) {
  .pro-login { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .panel { display: flex; flex-direction: column; justify-content: center; gap: 14px; padding: 60px; background: var(--color-primary); color: #fff; }
  .panel img { border-radius: 16px; background: #fff; }
  .panel h2 { margin: 0; font-size: 34px; }
  .panel p { max-width: 460px; margin: 0; color: rgb(255 255 255 / 85%); font-size: 17px; line-height: 1.5; }
  .panel ul { display: grid; gap: 10px; margin: 10px 0 0; padding-left: 20px; color: rgb(255 255 255 / 90%); font-size: 15px; }
  .brand-mobile { display: none; }
}
</style>
