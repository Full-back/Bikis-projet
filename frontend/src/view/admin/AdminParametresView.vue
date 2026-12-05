<script setup>
import { computed, onMounted, ref } from 'vue'
import { getParametres, majParametres } from '../../services/adminService'

const definitions = ref(null) // { cle: { valeur, type, label, aide, defaut } }
const valeurs = ref({})
const erreur = ref('')
const message = ref('')
const enregistrement = ref(false)

function remplir(data) {
  definitions.value = data
  valeurs.value = Object.fromEntries(Object.entries(data).map(([cle, d]) => [cle, d.valeur]))
}

// Seuls les champs changés sont envoyés
const modifies = computed(() => Object.fromEntries(Object.entries(valeurs.value).filter(([cle, v]) => v !== definitions.value?.[cle]?.valeur)))
const aDesModifs = computed(() => Object.keys(modifies.value).length > 0)

async function enregistrer() {
  erreur.value = ''
  message.value = ''
  enregistrement.value = true
  try {
    await majParametres(modifies.value)
    remplir(await getParametres())
    message.value = 'Paramètres enregistrés. Ils s’appliquent immédiatement.'
  } catch (e) { erreur.value = e.message } finally { enregistrement.value = false }
}
function reinitialiser(cle) { valeurs.value[cle] = definitions.value[cle].defaut }

onMounted(async () => {
  try { remplir(await getParametres()) } catch (e) { erreur.value = e.message }
})
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Paramètres généraux</h1>
        <p>Réglages appliqués à toute la plateforme. Chaque modification est inscrite au journal.</p>
      </div>
    </header>

    <p v-if="message" class="pro-success" role="status">{{ message }}</p>
    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
    <div v-if="!definitions && !erreur" class="pro-card pro-skeleton" />

    <form v-if="definitions" class="pro-card form" @submit.prevent="enregistrer">
      <div v-for="(d, cle) in definitions" :key="cle" class="champ">
        <label v-if="d.type === 'bool'" class="adm-check interrupteur">
          <input v-model="valeurs[cle]" type="checkbox" />
          <span><strong>{{ d.label }}</strong><small v-if="d.aide" class="adm-muted">{{ d.aide }}</small></span>
        </label>
        <label v-else class="pro-label">{{ d.label }}
          <input v-if="d.type === 'int'" v-model.number="valeurs[cle]" class="pro-input" type="number" min="1" />
          <input v-else v-model="valeurs[cle]" class="pro-input" type="text" maxlength="255" />
          <small v-if="d.aide" class="adm-muted aide">{{ d.aide }}</small>
        </label>
        <button v-if="valeurs[cle] !== d.defaut" type="button" class="defaut" @click="reinitialiser(cle)">Valeur par défaut ({{ d.type === 'bool' ? (d.defaut ? 'activé' : 'désactivé') : d.defaut || 'vide' }})</button>
      </div>

      <div class="pied">
        <button type="submit" class="pro-btn" :disabled="!aDesModifs || enregistrement">{{ enregistrement ? 'Enregistrement…' : 'Enregistrer' }}</button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.form { display: grid; gap: 4px; max-width: 640px; }
.champ { display: grid; gap: 4px; padding: 12px 0; border-bottom: 1px solid var(--color-border); }
.aide { font-weight: 500; }
.interrupteur { align-items: flex-start; }
.interrupteur span { display: grid; gap: 2px; }
.defaut { justify-self: start; padding: 0; border: 0; background: none; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
.pied { display: flex; justify-content: flex-end; padding-top: 12px; }
</style>
