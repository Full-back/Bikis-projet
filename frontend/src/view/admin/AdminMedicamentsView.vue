<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  chercherCatalogue, fusionnerMedicament, getMedicamentsEnAttente,
  modifierMedicament, refuserMedicaments, validerMedicaments,
} from '../../services/adminService'

// Médicaments ajoutés par les pharmacies (import Excel) : cachés aux clients jusqu'à validation
const recherche = ref('')
const page = ref(1)
const liste = ref({ medicaments: [], pages: 1, total: 0 })
const selection = ref(new Set())
const chargement = ref(true)
const occupe = ref(false)
const erreur = ref('')
const message = ref('')
let minuteur = null

// Fenêtres "Modifier" et "Rattacher à un médicament existant"
const edition = ref(null)
const fusion = ref(null)
const resultatsFusion = ref([])

const toutCoche = computed(() => liste.value.medicaments.length > 0 && liste.value.medicaments.every((m) => selection.value.has(m.id)))

async function charger() {
  chargement.value = true
  erreur.value = ''
  try {
    liste.value = await getMedicamentsEnAttente({ q: recherche.value.trim(), page: page.value })
    selection.value = new Set()
  } catch (e) { erreur.value = e.message } finally { chargement.value = false }
}
function chercher() { clearTimeout(minuteur); minuteur = setTimeout(() => { page.value = 1; charger() }, 300) }
function allerA(p) { page.value = p; charger(); window.scrollTo({ top: 0 }) }

function basculer(id) {
  const s = new Set(selection.value)
  s.has(id) ? s.delete(id) : s.add(id)
  selection.value = s
}
function toutBasculer() {
  selection.value = toutCoche.value ? new Set() : new Set(liste.value.medicaments.map((m) => m.id))
}

async function action(fn, texte) {
  occupe.value = true
  erreur.value = ''
  message.value = ''
  try {
    message.value = texte(await fn())
    await charger()
  } catch (e) { erreur.value = e.message } finally { occupe.value = false }
}

const valider = (ids) => action(() => validerMedicaments(ids), (r) => `${r.valides} médicament(s) validé(s) : ils sont maintenant visibles des clients.`)
function toutValider() {
  if (!window.confirm(`Valider les ${liste.value.total} médicament(s) en attente ? Ils deviendront visibles de tous les clients.`)) return
  valider('tous')
}
function refuser(ids) {
  if (!window.confirm(`Refuser ${ids.length} proposition(s) ? Elles seront supprimées, ainsi que le stock correspondant dans les pharmacies.`)) return
  action(() => refuserMedicaments(ids), (r) => `${r.refuses} proposition(s) refusée(s).`)
}

function ouvrirEdition(m) {
  edition.value = { id: m.id, nom: m.nom, dci: m.dci, dosage: m.dosage ?? '', forme: m.forme ?? '', ordonnance: m.ordonnance }
}
async function enregistrerEdition() {
  const { id, ...champs } = edition.value
  edition.value = null
  await action(() => modifierMedicament(id, champs), () => 'Médicament modifié.')
}

function ouvrirFusion(m) {
  fusion.value = { medicament: m, q: m.nom.split(' ')[0] }
  chercherFusion()
}
async function chercherFusion() {
  if ((fusion.value?.q ?? '').trim().length < 2) { resultatsFusion.value = []; return }
  try { resultatsFusion.value = await chercherCatalogue(fusion.value.q.trim()) } catch (e) { erreur.value = e.message }
}
async function rattacher(cible) {
  const m = fusion.value.medicament
  fusion.value = null
  await action(() => fusionnerMedicament(m.id, cible.id), () => `« ${m.nom} » rattaché à ${cible.nom} ${cible.dosage ?? ''}.`)
}

const date = (iso) => (iso ? new Date(iso).toLocaleDateString('fr-FR') : '—')
onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Médicaments à valider</h1>
        <p>Ajoutés par les pharmacies lors d’un import. Ils sont déjà dans leur stock, mais invisibles des clients jusqu’à validation ({{ liste.total }} en attente).</p>
      </div>
      <button v-if="liste.total" type="button" class="pro-btn" :disabled="occupe" @click="toutValider">Tout valider ({{ liste.total }})</button>
    </header>

    <div class="adm-toolbar">
      <input v-model="recherche" class="pro-input" type="search" placeholder="Rechercher un nom ou un code-barres" aria-label="Rechercher" @input="chercher" />
      <template v-if="selection.size">
        <button type="button" class="pro-btn pro-btn--small" :disabled="occupe" @click="valider([...selection])">Valider ({{ selection.size }})</button>
        <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="occupe" @click="refuser([...selection])">Refuser ({{ selection.size }})</button>
      </template>
    </div>

    <p v-if="message" class="pro-success" role="status">{{ message }}</p>
    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>

    <div class="pro-card adm-scroll">
      <p v-if="chargement && !liste.medicaments.length" class="pro-empty">Chargement…</p>
      <p v-else-if="!liste.medicaments.length" class="pro-empty">Aucun médicament en attente.</p>
      <table v-else class="adm-table">
        <thead>
          <tr>
            <th><input type="checkbox" class="case" :checked="toutCoche" aria-label="Tout sélectionner sur cette page" @change="toutBasculer" /></th>
            <th>Médicament</th>
            <th>Code-barres</th>
            <th>Proposé par</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="m in liste.medicaments" :key="m.id">
            <td><input type="checkbox" class="case" :checked="selection.has(m.id)" :aria-label="`Sélectionner ${m.nom}`" @change="basculer(m.id)" /></td>
            <td>
              <strong>{{ m.nom }}</strong> <span class="adm-muted">{{ m.dosage }}</span>
              <div v-if="m.dci || m.forme" class="adm-muted">{{ [m.dci, m.forme].filter(Boolean).join(' · ') }}</div>
            </td>
            <td class="adm-muted">{{ m.code || '—' }}</td>
            <td>
              {{ m.proposePar ?? '—' }}
              <div class="adm-muted">{{ date(m.date) }}<template v-if="m.pharmacies > 1"> · {{ m.pharmacies }} pharmacies</template></div>
            </td>
            <td>
              <div class="actions">
                <button type="button" class="pro-btn pro-btn--small" :disabled="occupe" @click="valider([m.id])">Valider</button>
                <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="occupe" @click="ouvrirEdition(m)">Modifier</button>
                <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="occupe" title="C'est un médicament déjà dans la base (doublon, faute de frappe)" @click="ouvrirFusion(m)">Rattacher</button>
                <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="occupe" @click="refuser([m.id])">Refuser</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="liste.pages > 1" class="adm-pager" aria-label="Pages">
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page <= 1" @click="allerA(page - 1)">Précédent</button>
      <span class="adm-muted">Page {{ page }} / {{ liste.pages }}</span>
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page >= liste.pages" @click="allerA(page + 1)">Suivant</button>
    </nav>

    <!-- Modifier avant de valider -->
    <div v-if="edition" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="edit-titre" @click.self="edition = null">
      <form class="pro-modal__box" @submit.prevent="enregistrerEdition">
        <h2 id="edit-titre">Modifier le médicament</h2>
        <label class="champ">Nom commercial<input v-model="edition.nom" class="pro-input" required maxlength="150" /></label>
        <label class="champ">Molécule (DCI)<input v-model="edition.dci" class="pro-input" maxlength="150" placeholder="ex : Paracétamol" /></label>
        <label class="champ">Dosage<input v-model="edition.dosage" class="pro-input" maxlength="60" placeholder="ex : 500 mg" /></label>
        <label class="champ">Forme<input v-model="edition.forme" class="pro-input" maxlength="100" placeholder="ex : Comprimé" /></label>
        <label class="adm-check"><input v-model="edition.ordonnance" type="checkbox" /> Sur ordonnance</label>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" @click="edition = null">Annuler</button>
          <button type="submit" class="pro-btn">Enregistrer</button>
        </div>
      </form>
    </div>

    <!-- Rattacher à un médicament existant -->
    <div v-if="fusion" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="fusion-titre" @click.self="fusion = null">
      <div class="pro-modal__box">
        <h2 id="fusion-titre">Rattacher « {{ fusion.medicament.nom }} {{ fusion.medicament.dosage ?? '' }} »</h2>
        <p class="adm-muted">Choisissez le médicament de la base Bikis qui correspond. Le stock des pharmacies sera déplacé dessus et ce nom deviendra un synonyme pour la recherche.</p>
        <input v-model="fusion.q" class="pro-input" type="search" placeholder="Rechercher dans la base Bikis" aria-label="Rechercher" @input="chercherFusion" />
        <ul class="choix">
          <li v-if="!resultatsFusion.length" class="adm-muted">Aucun médicament validé trouvé.</li>
          <li v-for="c in resultatsFusion" :key="c.id">
            <span><strong>{{ c.nom }}</strong> <span class="adm-muted">{{ c.dosage }} · {{ c.code || 'sans code' }}</span></span>
            <button type="button" class="pro-btn pro-btn--small" @click="rattacher(c)">Choisir</button>
          </li>
        </ul>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" @click="fusion = null">Annuler</button>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.case { width: 18px; height: 18px; accent-color: var(--color-primary); }
.champ { display: grid; gap: 4px; font-size: 13px; font-weight: 700; }
.choix { display: grid; max-height: 280px; overflow: auto; margin: 0; padding: 0; list-style: none; }
.choix li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--color-border); }
.choix li:last-child { border-bottom: 0; }
</style>
