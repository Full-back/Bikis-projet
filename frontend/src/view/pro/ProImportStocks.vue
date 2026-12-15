<script setup>
import { computed, ref } from 'vue'
import { apercuImport, appliquerImport, telechargerStockExcel } from '../../services/proService'
import { formatFcfa } from '../../utils/formatFcfa'

const emit = defineEmits(['fermer', 'importe'])

const fichier = ref(null)
const analyse = ref(null)
const filtre = ref('changements')
const absentsEnRupture = ref(false)
const chargement = ref(false)
const erreur = ref('')
const glisser = ref(false)

const TYPES = {
  maj: { label: 'Mis à jour', ton: 'tone-info' },
  ajout: { label: 'Ajouté au catalogue', ton: 'tone-success' },
  nouveau: { label: 'Nouveau (à valider)', ton: 'tone-warning' },
  inchange: { label: 'Inchangé', ton: 'tone-muted' },
  inconnu: { label: 'Inconnu', ton: 'tone-warning' },
  erreur: { label: 'Erreur', ton: 'tone-danger' },
}

const CHANGEMENTS = ['maj', 'ajout', 'nouveau']
const aAppliquer = computed(() => (analyse.value ? CHANGEMENTS.reduce((n, t) => n + (analyse.value.resume[t] ?? 0), 0) : 0))
const lignesAffichees = computed(() => {
  const lignes = analyse.value?.lignes ?? []
  if (filtre.value === 'changements') return lignes.filter((l) => CHANGEMENTS.includes(l.type))
  if (filtre.value === 'problemes') return lignes.filter((l) => l.type === 'inconnu' || l.type === 'erreur')
  return lignes
})

async function choisir(f) {
  if (!f) return
  fichier.value = f
  analyse.value = null
  erreur.value = ''
  chargement.value = true
  try {
    analyse.value = await apercuImport(f)
    // On montre d'abord ce qui va changer ; s'il n'y a rien, les problèmes
    filtre.value = aAppliquer.value ? 'changements' : 'problemes'
  } catch (e) {
    erreur.value = e.message
  } finally {
    chargement.value = false
  }
}

function deposer(e) {
  glisser.value = false
  choisir(e.dataTransfer.files?.[0])
}

async function appliquer() {
  if (absentsEnRupture.value && !window.confirm(`${analyse.value.resume.absents} médicament(s) de votre catalogue absents du fichier vont passer en rupture. Continuer ?`)) return
  erreur.value = ''
  chargement.value = true
  try {
    const r = await appliquerImport(fichier.value, absentsEnRupture.value)
    emit('importe', `${r.enregistrees} ligne(s) de stock mises à jour depuis « ${fichier.value.name} ».`)
  } catch (e) {
    erreur.value = e.message
  } finally {
    chargement.value = false
  }
}

async function telecharger() {
  try { await telechargerStockExcel() } catch (e) { erreur.value = e.message }
}

function recommencer() { fichier.value = null; analyse.value = null; erreur.value = '' }
const prix = (n) => (n == null ? '—' : formatFcfa(n))
</script>

<template>
  <div class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="import-titre" @click.self="emit('fermer')">
    <div class="pro-modal__box boite">
      <h2 id="import-titre">Importer mon stock (Excel)</h2>
      <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>

      <!-- Étape 1 : choisir le fichier -->
      <template v-if="!analyse">
        <ol class="etapes">
          <li>Exportez votre stock depuis votre logiciel, ou <button type="button" class="lien" @click="telecharger">téléchargez votre stock Bikis actuel</button> pour le compléter.</li>
          <li>Le tableau doit avoir une ligne de titres avec <strong>Quantité</strong> et <strong>Code-barres</strong> ou <strong>Médicament</strong> (le <strong>Prix</strong> est obligatoire pour un médicament que vous n’aviez pas encore).</li>
          <li>Déposez le fichier ici : vous verrez un aperçu avant tout changement.</li>
        </ol>
        <label class="zone" :class="{ survol: glisser, occupe: chargement }" @dragover.prevent="glisser = true" @dragleave="glisser = false" @drop.prevent="deposer">
          <input type="file" accept=".xlsx,.csv,.ods" class="cache" :disabled="chargement" @change="choisir($event.target.files?.[0])" />
          <strong>{{ chargement ? 'Lecture du fichier…' : 'Choisir un fichier' }}</strong>
          <small>ou le glisser ici · Excel (.xlsx), CSV ou LibreOffice (.ods) · 5 Mo max</small>
        </label>
      </template>

      <!-- Étape 2 : aperçu -->
      <template v-else>
        <p class="fichier">📄 {{ fichier.name }} <button type="button" class="lien" @click="recommencer">Changer de fichier</button></p>
        <div class="resume">
          <span v-for="(t, cle) in TYPES" :key="cle" class="pro-tag" :class="t.ton">{{ analyse.resume[cle] }} {{ t.label.toLowerCase() }}</span>
        </div>

        <div class="pro-chips petit" role="group" aria-label="Lignes affichées">
          <button type="button" :class="{ active: filtre === 'changements' }" @click="filtre = 'changements'">Changements ({{ aAppliquer }})</button>
          <button type="button" :class="{ active: filtre === 'problemes' }" @click="filtre = 'problemes'">À vérifier ({{ analyse.resume.inconnu + analyse.resume.erreur }})</button>
          <button type="button" :class="{ active: filtre === 'tout' }" @click="filtre = 'tout'">Tout ({{ analyse.lignes.length }})</button>
        </div>

        <div class="tableau">
          <p v-if="!lignesAffichees.length" class="pro-empty">Rien à afficher ici.</p>
          <div v-for="l in lignesAffichees" :key="l.ligne" class="ligne">
            <span class="num">L{{ l.ligne }}</span>
            <div class="desc">
              <strong>{{ l.medicament || l.nomFichier || l.code || '—' }}</strong>
              <small v-if="l.message">{{ l.message }}<template v-if="l.type === 'inconnu' && l.code"> (code {{ l.code }})</template></small>
              <small v-else-if="l.type === 'maj'">
                Quantité {{ l.ancienneQuantite }} → <b>{{ l.quantite }}</b><template v-if="l.prix !== null && l.prix !== l.ancienPrix"> · prix {{ prix(l.ancienPrix) }} → <b>{{ prix(l.prix) }}</b></template>
              </small>
              <small v-else-if="l.type === 'ajout'">{{ l.quantite }} boîte(s) à {{ prix(l.prix) }}</small>
              <small v-if="l.type === 'nouveau'">{{ l.quantite }} boîte(s) à {{ prix(l.prix) }}</small>
            </div>
            <span class="pro-tag" :class="TYPES[l.type].ton">{{ TYPES[l.type].label }}</span>
          </div>
        </div>

        <label v-if="analyse.resume.absents" class="absents">
          <input v-model="absentsEnRupture" type="checkbox" />
          <span>Mettre en rupture les <strong>{{ analyse.resume.absents }}</strong> médicament(s) de mon catalogue absents de ce fichier <small>(à cocher si le fichier contient tout votre stock)</small></span>
        </label>
        <p v-if="analyse.resume.nouveau" class="aide">Les <strong>{{ analyse.resume.nouveau }}</strong> nouveaux médicaments entrent tout de suite dans votre stock. Les clients les verront dès que l’équipe Bikis les aura validés.</p>
        <p v-if="analyse.resume.inconnu" class="aide">Les médicaments inconnus sans nom sont ignorés : ajoutez une colonne « Médicament » pour les proposer.</p>
      </template>

      <div class="pro-modal__actions">
        <button type="button" class="pro-btn pro-btn--ghost" @click="emit('fermer')">Annuler</button>
        <button v-if="analyse" type="button" class="pro-btn" :disabled="chargement || (!aAppliquer && !absentsEnRupture)" @click="appliquer">
          {{ chargement ? 'Enregistrement…' : aAppliquer ? `Appliquer ${aAppliquer} changement(s)` : 'Appliquer' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.boite { width: min(100%, 720px); }
.etapes { display: grid; gap: 8px; margin: 0; padding-left: 20px; font-size: 14px; line-height: 1.45; }
.lien { padding: 0; border: 0; background: none; color: var(--color-primary); font: inherit; font-weight: 800; text-decoration: underline; cursor: pointer; }
.zone { display: grid; gap: 4px; place-items: center; padding: 32px 16px; border: 2px dashed var(--color-border); border-radius: 14px; background: var(--color-bg); text-align: center; cursor: pointer; }
.zone.survol { border-color: var(--color-primary); background: var(--color-primary-light); }
.zone.occupe { cursor: wait; opacity: .7; }
.zone strong { color: var(--color-primary); font-size: 16px; }
.zone small { color: var(--color-text-muted); font-size: 12px; }
.cache { position: absolute; width: 1px; height: 1px; opacity: 0; }
.fichier { margin: 0; font-size: 14px; font-weight: 700; }
.resume { display: flex; flex-wrap: wrap; gap: 6px; }
.petit button { min-height: 32px; padding: 0 10px; font-size: 12px; }
.tableau { display: grid; max-height: 320px; overflow: auto; border: 1px solid var(--color-border); border-radius: 10px; }
.ligne { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-bottom: 1px solid var(--color-border); }
.ligne:last-child { border-bottom: 0; }
.num { flex-shrink: 0; width: 42px; color: var(--color-text-muted); font-size: 12px; font-weight: 700; }
.desc { display: grid; flex: 1; gap: 2px; min-width: 0; }
.desc strong { overflow: hidden; font-size: 14px; text-overflow: ellipsis; white-space: nowrap; }
.desc small { color: var(--color-text-muted); font-size: 12px; }
.ligne .pro-tag { flex-shrink: 0; }
.absents { display: flex; align-items: flex-start; gap: 10px; font-size: 13px; cursor: pointer; }
.absents input { width: 18px; height: 18px; margin-top: 2px; accent-color: var(--color-primary); }
.absents small { color: var(--color-text-muted); }
.aide { margin: 0; color: var(--color-text-muted); font-size: 12px; }
@media (max-width: 599px) { .ligne { flex-wrap: wrap; } .ligne .pro-tag { margin-left: 52px; } }
</style>
