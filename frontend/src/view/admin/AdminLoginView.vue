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

// Retour vers la page /admin demandée (uniquement dans l'administration)
function destination() {
  const r = route.query.redirect
  return typeof r === 'string' && /^\/admin(\/|$)/.test(r) && !r.startsWith('/admin/connexion') ? r : { name: 'admin-dashboard' }
}

async function connexion() {
  erreur.value = ''
  if (!email.value.trim() || !password.value) { erreur.value = 'Saisissez votre email et votre mot de passe.'; return }
  chargement.value = true
  try {
    await auth.loginAdmin(email.value.trim(), password.value)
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

onMounted(async () => {
  if (auth.isAuthenticated && !auth.user) await auth.fetchMe()
  if (auth.isAdmin) router.replace(destination())
})
</script>

<template>
  <main class="admin-login">
    <form class="card" novalidate @submit.prevent="connexion">
      <div class="brand">
        <img src="/images/bikis-logo-192x192.png" alt="" width="44" height="44" />
        <span><strong>Bikis</strong><small>Administration</small></span>
      </div>
      <h1>Connexion administrateur</h1>
      <p class="sub">Accès réservé à l’équipe Bikis.</p>

      <p v-if="erreur" class="error" role="alert">{{ erreur }}</p>

      <label>Email
        <input v-model="email" type="email" autocomplete="username" inputmode="email" required />
      </label>
      <label>Mot de passe
        <span class="password">
          <input v-model="password" :type="voirMotDePasse ? 'text' : 'password'" autocomplete="current-password" required />
          <button type="button" :aria-label="voirMotDePasse ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="voirMotDePasse = !voirMotDePasse">{{ voirMotDePasse ? 'Masquer' : 'Afficher' }}</button>
        </span>
      </label>

      <button type="submit" class="submit" :disabled="chargement">{{ chargement ? 'Connexion…' : 'Se connecter' }}</button>
    </form>
  </main>
</template>

<style scoped>
.admin-login { display: grid; min-height: 100svh; place-items: center; padding: 24px 16px; background: #1c2420; color: var(--color-text); text-align: left; }
.card { display: grid; gap: 14px; width: min(100%, 400px); padding: 28px 24px; border-radius: 18px; background: var(--color-surface); }
.brand { display: flex; align-items: center; gap: 10px; }
.brand img { border-radius: 12px; }
.brand span { display: grid; }
.brand strong { color: var(--color-primary); font-size: 18px; }
.brand small { color: var(--color-text-muted); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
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
</style>
