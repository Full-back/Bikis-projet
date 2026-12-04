<script setup>
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { dernierJour, useRappels } from '../composables/useRappels'

const route = useRoute()
const { enCours, termines, prisesDuJour, ajouter, supprimer, basculerPrise } = useRappels()

// Formulaire (le nom peut être pré-rempli : /reminder?medicament=Amoxicilline)
const afficherFormulaire = ref(!!route.query.medicament)
const medicament = ref(String(route.query.medicament ?? ''))
const dose = ref('')
const heures = ref(['08:00'])
const jours = ref('')
const erreur = ref('')

const frequences = [
  { label: '1 fois / jour', heures: ['08:00'] },
  { label: '2 fois / jour', heures: ['08:00', '20:00'] },
  { label: '3 fois / jour', heures: ['08:00', '14:00', '20:00'] },
]

function ajouterHeure() {
  if (heures.value.length < 6) heures.value.push('12:00')
}

function retirerHeure(index) {
  if (heures.value.length > 1) heures.value.splice(index, 1)
}

function enregistrer() {
  erreur.value = ''
  if (!medicament.value.trim()) { erreur.value = 'Indiquez le nom du médicament.'; return }
  if (heures.value.some((heure) => !heure)) { erreur.value = 'Choisissez une heure pour chaque prise.'; return }
  if (jours.value && (Number(jours.value) < 1 || Number(jours.value) > 365)) { erreur.value = 'La durée doit être entre 1 et 365 jours.'; return }

  ajouter({ medicament: medicament.value, dose: dose.value, heures: heures.value, jours: jours.value })
  medicament.value = ''; dose.value = ''; heures.value = ['08:00']; jours.value = ''
  afficherFormulaire.value = false
}

function confirmerSuppression(rappel) {
  if (window.confirm(`Supprimer le rappel « ${rappel.medicament} » ?`)) supprimer(rappel.id)
}

function formatJour(jour) {
  return new Date(`${jour}T00:00:00`).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })
}

const resteAPrendre = computed(() => prisesDuJour.value.filter((p) => !p.prise).length)
</script>

<template>
  <main class="page">
    <div class="page__content">
      <div class="view-heading">
        <h1>Rappels de prise</h1>
        <p>Ne plus oublier vos médicaments. Les rappels restent sur ce téléphone.</p>
      </div>

      <!-- Aujourd'hui -->
      <section class="block" aria-labelledby="today-title">
        <div class="block__head">
          <h2 id="today-title">Aujourd’hui</h2>
          <span v-if="prisesDuJour.length">{{ resteAPrendre ? `${resteAPrendre} prise(s) restante(s)` : 'Tout est pris ✓' }}</span>
        </div>
        <p v-if="!prisesDuJour.length" class="surface empty">Aucune prise prévue aujourd’hui.</p>
        <ul v-else class="doses">
          <li v-for="prise in prisesDuJour" :key="`${prise.rappelId}-${prise.heure}`" class="surface dose" :class="{ 'dose--done': prise.prise, 'dose--late': prise.due && !prise.prise }">
            <span class="dose__time">{{ prise.heure.replace(':', 'h') }}</span>
            <span class="dose__body">
              <strong>{{ prise.medicament }}</strong>
              <small>{{ prise.dose || 'Dose non précisée' }}<template v-if="prise.due && !prise.prise"> · à prendre</template></small>
            </span>
            <button type="button" class="dose__check" :aria-pressed="prise.prise" @click="basculerPrise(prise.rappelId, prise.heure)">
              {{ prise.prise ? '✓ Pris' : 'Marquer pris' }}
            </button>
          </li>
        </ul>
      </section>

      <!-- Traitements -->
      <section class="block" aria-labelledby="treatments-title">
        <div class="block__head">
          <h2 id="treatments-title">Mes traitements</h2>
          <button v-if="!afficherFormulaire" type="button" class="link-button" @click="afficherFormulaire = true">+ Ajouter</button>
        </div>

        <form v-if="afficherFormulaire" class="surface form" @submit.prevent="enregistrer">
          <label>Médicament
            <input v-model="medicament" type="text" maxlength="80" placeholder="Ex : Amoxicilline 500 mg" autocomplete="off" />
          </label>
          <label>Dose (facultatif)
            <input v-model="dose" type="text" maxlength="60" placeholder="Ex : 1 comprimé" autocomplete="off" />
          </label>

          <fieldset>
            <legend>Heures de prise</legend>
            <div class="chips">
              <button v-for="frequence in frequences" :key="frequence.label" type="button" :class="{ active: heures.join() === frequence.heures.join() }" @click="heures = [...frequence.heures]">{{ frequence.label }}</button>
            </div>
            <div class="times">
              <span v-for="(heure, index) in heures" :key="index" class="time">
                <input v-model="heures[index]" type="time" :aria-label="`Heure de la prise ${index + 1}`" />
                <button v-if="heures.length > 1" type="button" :aria-label="`Retirer la prise ${index + 1}`" @click="retirerHeure(index)">×</button>
              </span>
              <button v-if="heures.length < 6" type="button" class="link-button" @click="ajouterHeure">+ heure</button>
            </div>
          </fieldset>

          <label>Durée du traitement en jours (vide = sans fin)
            <input v-model="jours" type="number" min="1" max="365" inputmode="numeric" placeholder="Ex : 7" />
          </label>

          <p v-if="erreur" class="error" role="alert">{{ erreur }}</p>
          <p class="hint">Suivez la posologie de votre ordonnance ou de votre pharmacien.</p>
          <div class="form__actions">
            <button type="button" class="secondary" @click="afficherFormulaire = false">Annuler</button>
            <button type="submit" class="primary">Enregistrer</button>
          </div>
        </form>

        <p v-if="!enCours.length && !afficherFormulaire" class="surface empty">Aucun traitement. Ajoutez-en un pour recevoir vos rappels dans la cloche 🔔.</p>
        <ul v-else class="treatments">
          <li v-for="rappel in enCours" :key="rappel.id" class="surface treatment">
            <span class="treatment__body">
              <strong>{{ rappel.medicament }}</strong>
              <small>{{ [rappel.dose, rappel.heures.map((h) => h.replace(':', 'h')).join(' · ')].filter(Boolean).join(' — ') }}</small>
              <small>{{ dernierJour(rappel) ? `Jusqu’au ${formatJour(dernierJour(rappel))}` : 'Sans date de fin' }}</small>
            </span>
            <button type="button" class="delete" :aria-label="`Supprimer ${rappel.medicament}`" @click="confirmerSuppression(rappel)">Supprimer</button>
          </li>
        </ul>

        <details v-if="termines.length" class="finished">
          <summary>Traitements terminés ({{ termines.length }})</summary>
          <ul class="treatments">
            <li v-for="rappel in termines" :key="rappel.id" class="surface treatment treatment--finished">
              <span class="treatment__body"><strong>{{ rappel.medicament }}</strong><small>Terminé le {{ formatJour(dernierJour(rappel)) }}</small></span>
              <button type="button" class="delete" @click="supprimer(rappel.id)">Supprimer</button>
            </li>
          </ul>
        </details>
      </section>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.block { margin-bottom: 26px; }
.block__head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
.block__head h2 { margin: 0; color: var(--color-text); font-size: 17px; }
.block__head span { color: var(--color-text-muted); font-size: 13px; font-weight: 700; }
.empty { margin: 0; padding: 18px; color: var(--color-text-muted); font-size: 14px; }
.doses, .treatments { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
.dose { display: flex; align-items: center; gap: 12px; padding: 12px 14px; }
.dose--late { border-color: var(--color-accent); }
.dose--done { opacity: .65; }
.dose__time { flex-shrink: 0; min-width: 54px; color: var(--color-primary); font-size: 16px; font-weight: 800; }
.dose__body, .treatment__body { display: grid; flex: 1; gap: 3px; min-width: 0; }
.dose__body strong, .treatment__body strong { color: var(--color-text); font-size: 14px; }
.dose__body small, .treatment__body small { color: var(--color-text-muted); font-size: 12px; }
.dose__check { flex-shrink: 0; min-height: 40px; padding: 0 12px; border: 1px solid var(--color-primary); border-radius: 8px; background: transparent; color: var(--color-primary); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
.dose--done .dose__check { background: var(--color-primary); color: #fff; }
.treatment { display: flex; align-items: center; gap: 12px; padding: 14px; }
.treatment--finished { opacity: .7; }
.delete { flex-shrink: 0; min-height: 36px; padding: 0 10px; border: 0; border-radius: 8px; background: transparent; color: var(--color-danger); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
.link-button { min-height: 36px; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
.form { display: grid; gap: 14px; margin-bottom: 12px; padding: 16px; text-align: left; }
.form label, .form legend { display: grid; gap: 6px; color: var(--color-text); font-size: 13px; font-weight: 800; }
.form fieldset { display: grid; gap: 10px; margin: 0; padding: 0; border: 0; }
.form input { min-height: 44px; padding: 0 12px; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-bg); color: var(--color-text); font: inherit; font-size: 15px; font-weight: 500; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.chips button { min-height: 36px; padding: 0 12px; border: 1px solid var(--color-border); border-radius: 999px; background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.chips button.active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }
.times { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.time { display: inline-flex; align-items: center; gap: 2px; }
.time button { width: 32px; height: 32px; border: 0; background: transparent; color: var(--color-text-muted); font-size: 18px; cursor: pointer; }
.error { margin: 0; color: var(--color-danger); font-size: 13px; font-weight: 700; }
.hint { margin: 0; color: var(--color-text-muted); font-size: 12px; }
.form__actions { display: flex; gap: 8px; }
.form__actions button { flex: 1; min-height: 44px; border-radius: 8px; font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
.primary { border: 0; background: var(--color-primary); color: #fff; }
.secondary { border: 1px solid var(--color-border); background: transparent; color: var(--color-text); }
.finished { margin-top: 14px; }
.finished summary { margin-bottom: 10px; color: var(--color-text-muted); font-size: 13px; font-weight: 700; cursor: pointer; }
@media (min-width: 900px) { .doses, .treatments { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
