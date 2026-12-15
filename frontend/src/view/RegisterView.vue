<template>
  <div class="auth-page">
    <div class="auth-card">
      <button class="back-button" type="button" aria-label="Retourner à l'accueil" @click="router.push({ name: 'home' })">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6" /></svg>
      </button>
      <div class="auth-header">
        <h1 class="logo">Bikis</h1>
        <p class="subtitle">Créez votre compte pour rechercher et réserver vos médicaments</p>
      </div>

      <div class="step-progress" aria-label="Progression de l'inscription">
        <span v-for="step in 3" :key="step" class="step-progress__item" :class="{ 'step-progress__item--active': currentStep >= step }">
          <b>{{ step }}</b>
          <small>{{ ['Identité', 'Coordonnées', 'Sécurité'][step - 1] }}</small>
        </span>
      </div>

      <!-- Étape de confirmation : code reçu par email -->
      <form v-if="verification && !registrationComplete" class="auth-form" @submit.prevent="validerCode">
        <div class="step-heading">
          <span>Dernière étape</span>
          <h2>Confirmez votre email</h2>
          <p>Nous avons envoyé un code à 6 chiffres à <strong>{{ verification.email }}</strong>. Il est valable {{ verification.minutes }} minutes.</p>
        </div>
        <div class="field">
          <label for="code">Code de confirmation</label>
          <input
            id="code" v-model="code" class="code-input" type="text" inputmode="numeric" autocomplete="one-time-code"
            maxlength="6" placeholder="••••••" :disabled="bloque" @input="code = code.replace(/\D/g, '')"
          />
          <p v-if="codeErreur" class="error" role="alert">{{ codeErreur }}</p>
          <p v-if="codeInfo" class="code-info" role="status">{{ codeInfo }}</p>
        </div>

        <div class="form-actions">
          <button class="previous-btn" type="button" @click="modifierEmail">Modifier l’email</button>
          <button type="submit" class="submit-btn" :disabled="loading || bloque || code.length !== 6">
            {{ loading ? 'Vérification…' : 'Confirmer' }}
          </button>
        </div>
        <button type="button" class="lien-renvoi" :disabled="renvoiEnCours || bloque || attenteRenvoi > 0" @click="renvoyer">
          {{ attenteRenvoi > 0 ? `Renvoyer le code (${attenteRenvoi} s)` : 'Je n’ai rien reçu : renvoyer le code' }}
        </button>
        <p class="code-aide">Pensez à regarder dans vos spams. Après 3 codes faux, l’adresse est bloquée 15 minutes.</p>
      </form>

      <form v-else-if="!registrationComplete" class="auth-form" @submit.prevent="handleRegister">
        <template v-if="currentStep === 1">
          <div class="step-heading"><span>Étape 1 sur 3</span><h2>Parlez-nous de vous</h2><p>Commencez avec votre identité.</p></div>
          <div class="name-fields">
            <div class="field">
              <label for="lastName">Nom</label>
              <input id="lastName" v-model="form.lastName" type="text" placeholder="Mabiala" autocomplete="family-name" />
              <p v-if="errors.lastName" class="error">{{ errors.lastName }}</p>
            </div>

            <div class="field">
              <label for="firstName">Prénom</label>
              <input id="firstName" v-model="form.firstName" type="text" placeholder="Jean" autocomplete="given-name" />
              <p v-if="errors.firstName" class="error">{{ errors.firstName }}</p>
            </div>
          </div>
        </template>

        <template v-else-if="currentStep === 2">
          <div class="step-heading"><span>Étape 2 sur 3</span><h2>Vos coordonnées</h2><p>Pour vous retrouver facilement.</p></div>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" v-model="form.email" type="email" placeholder="vous@email.com" autocomplete="email" />
            <p v-if="errors.email" class="error">{{ errors.email }}</p>
          </div>
          <div class="field">
            <label for="phone">Téléphone</label>
            <input id="phone" v-model="form.phone" type="tel" placeholder="ex. 06 123 45 67" autocomplete="tel" />
            <p v-if="errors.phone" class="error">{{ errors.phone }}</p>
          </div>
          <div class="field">
            <label for="dateNaissance">Date de naissance</label>
            <input id="dateNaissance" v-model="form.date_naissance" type="date" autocomplete="bday" />
            <p v-if="errors.date_naissance" class="error">{{ errors.date_naissance }}</p>
          </div>
        </template>

        <template v-else>
          <div class="step-heading"><span>Étape 3 sur 3</span><h2>Sécurisez votre compte</h2><p>Choisissez un mot de passe personnel.</p></div>
          <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" v-model="form.password" type="password" placeholder="8 caractères minimum" autocomplete="new-password" />
            <p v-if="errors.password" class="error">{{ errors.password }}</p>
          </div>
          <div class="field">
            <label for="passwordConfirm">Confirmer le mot de passe</label>
            <input id="passwordConfirm" v-model="form.passwordConfirm" type="password" placeholder="Retapez votre mot de passe" autocomplete="new-password" />
            <p v-if="errors.passwordConfirm" class="error">{{ errors.passwordConfirm }}</p>
          </div>
          <label class="terms">
            <input type="checkbox" v-model="form.acceptTerms" />
            J'accepte les <router-link to="/conditions">conditions d'utilisation</router-link>
          </label>
        </template>

        <p v-if="generalError" class="general-error">{{ generalError }}</p>

        <div class="form-actions">
          <button v-if="currentStep > 1" class="previous-btn" type="button" @click="currentStep -= 1">Retour</button>
          <button v-if="currentStep < 3" class="submit-btn" type="button" @click="nextStep">Continuer</button>
          <button v-else type="submit" class="submit-btn" :disabled="loading">
          {{ loading ? 'Création du compte...' : 'Créer mon compte' }}
          </button>
        </div>
      </form>

      <section v-if="registrationComplete" class="registration-success" role="status">
        <p>Votre compte a été créé. Votre profil pourrait bénéficier de l’ajout d’un aidant, que vous pourrez gérer depuis votre compte.</p>
        <button class="submit-btn" type="button" @click="router.push({ name: 'home' })">Continuer vers l’accueil</button>
      </section>

      <p v-if="!registrationComplete" class="switch-auth">
        Déjà un compte ?
        <router-link :to="{ name: 'login' }">Se connecter</router-link>
      </p>
    </div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

const router = useRouter()
const auth = useAuthStore()

const form = reactive({
  lastName: '',
  firstName: '',
  phone: '',
  email: '',
  date_naissance: '',
  password: '',
  passwordConfirm: '',
  acceptTerms: false,
})

const errors = reactive({
  lastName: '',
  firstName: '',
  phone: '',
  email: '',
  date_naissance: '',
  password: '',
  passwordConfirm: '',
})

const generalError = ref('')
const loading = ref(false)
const registrationComplete = ref(false)
const currentStep = ref(1)

function clearErrors(keys = Object.keys(errors)) {
  keys.forEach((key) => (errors[key] = ''))
}

function validateStep(step) {
  let valid = true

  if (step === 1) {
    clearErrors(['lastName', 'firstName'])
    if (!form.lastName.trim()) {
      errors.lastName = 'Veuillez entrer votre nom.'
      valid = false
    }
    if (!form.firstName.trim()) {
      errors.firstName = 'Veuillez entrer votre prénom.'
      valid = false
    }
  }

  if (step === 2) {
    clearErrors(['phone', 'email', 'date_naissance'])
    if (!form.phone.trim() && !form.email.trim()) {
      errors.phone = 'Renseignez un téléphone ou une adresse email.'
      errors.email = 'Renseignez un téléphone ou une adresse email.'
      valid = false
    }
    if (form.phone.trim() && !/^[0-9+ ]{8,15}$/.test(form.phone.trim())) {
      errors.phone = 'Numéro de téléphone invalide.'
      valid = false
    }
    if (form.email.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
      errors.email = 'Adresse email invalide.'
      valid = false
    }
    if (!form.date_naissance) {
      errors.date_naissance = 'Veuillez indiquer votre date de naissance.'
      valid = false
    }
  }

  if (step === 3) {
    clearErrors(['password', 'passwordConfirm'])
    if (form.password.length < 8) {
      errors.password = 'Le mot de passe doit contenir au moins 8 caractères.'
      valid = false
    }
    if (form.passwordConfirm !== form.password) {
      errors.passwordConfirm = 'Les mots de passe ne correspondent pas.'
      valid = false
    }
  }

  return valid
}

function nextStep() {
  generalError.value = ''
  if (validateStep(currentStep.value)) currentStep.value += 1
}

function validate() {
  return [1, 2, 3].every((step) => validateStep(step))
}

async function handleRegister() {
  generalError.value = ''
  if (currentStep.value < 3) {
    nextStep()
    return
  }

  if (!validate()) return

  if (!form.acceptTerms) {
    generalError.value = "Veuillez accepter les conditions d'utilisation."
    currentStep.value = 3
    return
  }

  loading.value = true
  try {
    const reponse = await auth.register({
      name: `${form.firstName.trim()} ${form.lastName.trim()}`.trim(),
      email: form.email.trim() || null,
      phone: form.phone.trim() || null,
      date_naissance: form.date_naissance,
      password: form.password,
      password_confirmation: form.passwordConfirm,
    })
    if (reponse?.verification_requise) {
      // Le compte sera créé après la saisie du code reçu par email
      verification.value = { email: reponse.email, minutes: reponse.minutes }
      code.value = ''
      codeErreur.value = ''
      codeInfo.value = ''
      demarrerAttenteRenvoi()
      return
    }
    terminerInscription()
  } catch (err) {
    if (['bloque', 'email_indisponible'].includes(err.response?.data?.code)) {
      generalError.value = err.response.data.message
      return
    }
    const serverErrors = err.response?.status === 422 ? err.response.data.errors ?? {} : {}
    const fieldMap = {
      name: 'firstName',
      email: 'email',
      phone: 'phone',
      date_naissance: 'date_naissance',
      password: 'password',
      password_confirmation: 'passwordConfirm',
    }
    Object.entries(serverErrors).forEach(([field, messages]) => {
      const target = fieldMap[field]
      if (target) errors[target] = messages?.[0] ?? 'Valeur invalide.'
    })
    const firstField = Object.keys(serverErrors)[0]
    if (firstField) {
      currentStep.value = ['name'].includes(firstField) ? 1 : ['email', 'phone', 'date_naissance'].includes(firstField) ? 2 : 3
      if (!fieldMap[firstField]) generalError.value = serverErrors[firstField]?.[0] ?? 'Veuillez vérifier les informations saisies.'
    } else {
      generalError.value = "Une erreur est survenue. Veuillez réessayer."
    }
  } finally {
    loading.value = false
  }
}

// ---------- Confirmation par code ----------
const verification = ref(null) // { email, minutes } quand un code a été envoyé
const code = ref('')
const codeErreur = ref('')
const codeInfo = ref('')
const bloque = ref(false)
const renvoiEnCours = ref(false)
const attenteRenvoi = ref(0)
let minuteur = null

function demarrerAttenteRenvoi(secondes = 30) {
  clearInterval(minuteur)
  attenteRenvoi.value = secondes
  minuteur = setInterval(() => {
    attenteRenvoi.value -= 1
    if (attenteRenvoi.value <= 0) clearInterval(minuteur)
  }, 1000)
}
onBeforeUnmount(() => clearInterval(minuteur))

function terminerInscription() {
  if (auth.suggereAidant) registrationComplete.value = true
  else router.push({ name: 'home' })
}

function modifierEmail() {
  verification.value = null
  bloque.value = false
  currentStep.value = 2
}

async function validerCode() {
  codeErreur.value = ''
  codeInfo.value = ''
  loading.value = true
  try {
    await auth.verifierInscription(verification.value.email, code.value)
    terminerInscription()
  } catch (err) {
    const data = err.response?.data ?? {}
    codeErreur.value = data.message ?? 'Vérification impossible. Réessayez.'
    code.value = ''
    if (data.code === 'bloque') bloque.value = true
    if (data.code === 'expire' || data.code === 'existe') {
      // Plus de code en attente : retour au formulaire
      generalError.value = data.message
      verification.value = null
      currentStep.value = data.code === 'existe' ? 2 : 3
    }
  } finally {
    loading.value = false
  }
}

async function renvoyer() {
  codeErreur.value = ''
  codeInfo.value = ''
  renvoiEnCours.value = true
  try {
    const data = await auth.renvoyerCode(verification.value.email)
    codeInfo.value = data.message
    demarrerAttenteRenvoi(60)
  } catch (err) {
    const data = err.response?.data ?? {}
    codeErreur.value = data.message ?? 'Renvoi impossible pour le moment.'
    if (data.code === 'bloque') bloque.value = true
  } finally {
    renvoiEnCours.value = false
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #e8f2ec 0%, #f8f5eb 55%, #f1dfc6 100%);
  padding: 32px 20px;
}

.auth-card {
  position: relative;
  width: 100%;
  max-width: 500px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(31, 92, 76, 0.12);
  border-radius: 24px;
  padding: 38px 34px 30px;
  box-shadow: 0 24px 60px rgba(31, 92, 76, 0.14);
  backdrop-filter: blur(12px);
}

.back-button { display: grid; width: 54px; height: 54px; margin-bottom: 18px; place-items: center; border: 0; border-radius: 50%; background: #4abd98; color: #fff; cursor: pointer; box-shadow: 0 8px 18px rgba(74, 189, 152, .2); transition: transform 160ms ease, background-color 160ms ease, box-shadow 160ms ease; }
.back-button svg { width: 29px; height: 29px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 2.8; }
.back-button:hover, .back-button:focus-visible { background: #36aa83; box-shadow: 0 10px 22px rgba(74, 189, 152, .28); transform: translateX(-2px); }

.auth-header {
  text-align: center;
  margin-bottom: 30px;
}

.logo {
  font-size: 34px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #1f5c4c;
  margin: 0 0 8px;
}

.subtitle {
  font-size: 14px;
  line-height: 1.5;
  color: #68756f;
  margin: 0;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.step-progress { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 26px; }
.step-progress__item { position: relative; display: grid; justify-items: center; gap: 6px; color: #a0aea7; font-size: 10px; }
.step-progress__item::after { content: ''; position: absolute; top: 13px; left: calc(50% + 17px); width: calc(100% - 34px); height: 2px; background: #e0e9e2; }
.step-progress__item:last-child::after { display: none; }
.step-progress__item b { position: relative; z-index: 1; display: grid; width: 26px; height: 26px; place-items: center; border-radius: 50%; background: #e0e9e2; color: #7f9086; font-size: 11px; }
.step-progress__item--active { color: var(--color-primary); font-weight: 800; }
.step-progress__item--active b { background: #4abd98; color: #fff; }
.step-progress__item--active::after { background: #a9dec7; }
.step-heading { display: grid; gap: 5px; margin-bottom: 4px; }
.step-heading span { color: var(--color-primary); font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
.step-heading h2 { margin: 0; color: #263d34; font-size: 21px; }
.step-heading p { margin: 0; color: #68756f; font-size: 13px; }

.name-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

label {
  font-size: 13px;
  font-weight: 600;
  color: #263d34;
}

input[type='text'],
input[type='tel'],
input[type='email'],
input[type='password'],
input[type='date'] {
  width: 100%;
  padding: 13px 14px;
  border: 1px solid #d7e2da;
  border-radius: 12px;
  background: #fbfdfb;
  font-size: 15px;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
}

input:focus {
  border-color: #1f5c4c;
  background: #fff;
  box-shadow: 0 0 0 4px rgba(31, 92, 76, 0.1);
}

.error {
  color: #dc2626;
  font-size: 12px;
  margin: 0;
}

.general-error {
  color: #dc2626;
  font-size: 13px;
  text-align: center;
  background: #fef2f2;
  padding: 10px;
  border-radius: 8px;
  margin: 0;
}

.terms {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 13px;
  color: #4b5563;
  cursor: pointer;
}

.terms a {
  color: #0f4d3a;
  font-weight: 600;
  text-decoration: none;
}

.submit-btn {
  margin-top: 8px;
  padding: 14px;
  background: #1f5c4c;
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.15s ease;
}

.form-actions { display: flex; gap: 10px; margin-top: 8px; }
.form-actions .submit-btn { flex: 1; margin-top: 0; }
.previous-btn { padding: 14px 18px; border: 1px solid #b8dfc7; border-radius: 12px; background: transparent; color: #1f5c4c; font-size: 15px; font-weight: 700; cursor: pointer; }
.previous-btn:hover, .previous-btn:focus-visible { background: #e8f2ec; }

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.switch-auth {
  text-align: center;
  font-size: 13px;
  color: #6b7280;
  margin-top: 22px;
}

.switch-auth a {
  color: #1f5c4c;
  font-weight: 600;
  text-decoration: none;
}

.code-input { font-size: 26px !important; font-weight: 800; letter-spacing: 12px; text-align: center; }
.code-info { margin: 0; color: var(--color-primary); font-size: 12px; font-weight: 700; }
.code-aide { margin: 0; color: #68756f; font-size: 12px; line-height: 1.4; text-align: center; }
.lien-renvoi { padding: 6px; border: 0; background: none; color: #1f5c4c; font: inherit; font-size: 13px; font-weight: 700; text-decoration: underline; cursor: pointer; }
.lien-renvoi:disabled { color: #a0aea7; text-decoration: none; cursor: not-allowed; }

.registration-success { display: grid; gap: 14px; color: #263d34; font-size: 14px; line-height: 1.5; text-align: center; }
.registration-success p { margin: 0; }

/* Mode sombre : cette page a des couleurs claires écrites en dur */
:global(body[data-theme='dark']) .auth-page { background: linear-gradient(135deg, #031b14 0%, #062419 55%, #0b2a1f 100%); }
:global(body[data-theme='dark']) .auth-card { border-color: var(--color-border); background: rgb(8 44 33 / 94%); box-shadow: 0 24px 60px rgb(0 0 0 / 40%); }
:global(body[data-theme='dark']) .logo,
:global(body[data-theme='dark']) .step-heading span,
:global(body[data-theme='dark']) .switch-auth a,
:global(body[data-theme='dark']) .terms a,
:global(body[data-theme='dark']) .lien-renvoi { color: #6fd0ad; }
:global(body[data-theme='dark']) .subtitle,
:global(body[data-theme='dark']) .step-heading p,
:global(body[data-theme='dark']) .switch-auth,
:global(body[data-theme='dark']) .terms,
:global(body[data-theme='dark']) .code-aide { color: var(--color-text-muted); }
:global(body[data-theme='dark']) label,
:global(body[data-theme='dark']) .step-heading h2,
:global(body[data-theme='dark']) .registration-success { color: var(--color-text); }
:global(body[data-theme='dark']) .auth-card input:not([type='checkbox']) { border-color: var(--color-border); background: var(--color-bg); color: var(--color-text); }
:global(body[data-theme='dark']) .auth-card input:focus { border-color: #6fd0ad; box-shadow: 0 0 0 4px rgb(111 208 173 / 15%); }
:global(body[data-theme='dark']) .submit-btn { background: var(--color-primary); }
:global(body[data-theme='dark']) .previous-btn { border-color: var(--color-border); color: var(--color-text); }
:global(body[data-theme='dark']) .previous-btn:hover { background: var(--color-primary-light); }
:global(body[data-theme='dark']) .step-progress__item b,
:global(body[data-theme='dark']) .step-progress__item::after { background: #1c4939; color: var(--color-text-muted); }
:global(body[data-theme='dark']) .general-error { background: rgb(228 112 92 / 14%); color: #f3a08f; }
:global(body[data-theme='dark']) .error { color: #f3a08f; }

@media (max-width: 480px) {
  .auth-page { padding: 20px 14px; }
  .auth-card { padding: 30px 20px 24px; border-radius: 20px; }
  .name-fields { grid-template-columns: 1fr; gap: 15px; }
  .auth-header { margin-bottom: 24px; }
  .step-progress { margin-bottom: 22px; }
  .step-heading h2 { font-size: 19px; }
}
</style>