<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { ajouterStock, getCatalogue, getStocks, majStock, majStocksGroupee, retirerStock } from '../../services/proService'
import { getParametresPublics } from '../../services/adminService'
import { formatFcfa } from '../../utils/formatFcfa'
import ProImportStocks from './ProImportStocks.vue'

const route = useRoute()
const router = useRouter()

const statuts = [
  { value: '', label: 'Tous' },
  { value: 'rupture', label: 'Rupture' },
  { value: 'limite', label: 'Stock bas' },
  { value: 'ok', label: 'Disponible' },
]
const libelles = { ok: 'Disponible', limite: 'Stock bas', rupture: 'Rupture' }
const tons = { ok: 'info', limite: 'warning', rupture: 'danger' }

const stocks = ref([])
const recherche = ref('')
const statut = ref(statuts.some((s) => s.value === route.query.statut) ? route.query.statut : '')
const etat = ref('loading')
const erreur = ref('')
const message = ref('')
const brouillons = ref({}) // { [id]: { quantite, prixUnitaire } } modifications non enregistrées
const enregistrement = ref(null)

// Import d'un fichier Excel / CSV
const fenetreImport = ref(false)
async function apresImport(texte) {
  fenetreImport.value = false
  brouillons.value = {} // les quantités viennent du fichier : on repart des valeurs du serveur
  await charger()
  message.value = texte
}

// Ajout depuis le catalogue Bikis
const fenetreAjout = ref(false)
const catalogue = ref([])
const rechercheCatalogue = ref('')
const choix = ref(null)
const nouveauPrix = ref('')
const nouvelleQuantite = ref('')
const erreurAjout = ref('')

// Mode rapide : liste compacte pour l'inventaire (choix mémorisé sur l'appareil)
const modeRapide = ref(localStorage.getItem('bikis_stocks_rapide') === '1')
watch(modeRapide, (v) => localStorage.setItem('bikis_stocks_rapide', v ? '1' : '0'))
const enregistrementGroupe = ref(false)

async function charger() {
  etat.value = 'loading'
  try {
    stocks.value = await getStocks({ q: recherche.value, statut: statut.value })
    // On garde les modifications pas encore enregistrées (changement de filtre ou de recherche)
    const anciens = brouillons.value
    brouillons.value = Object.fromEntries(stocks.value.map((s) => [s.id, anciens[s.id] && modifieBrouillon(anciens[s.id], s) ? anciens[s.id] : { quantite: s.quantite, prixUnitaire: s.prixUnitaire }]))
    etat.value = 'ready'
  } catch (e) {
    erreur.value = e.message
    etat.value = 'error'
  }
}

const modifieBrouillon = (b, stock) => Number(b.quantite) !== stock.quantite || Number(b.prixUnitaire) !== stock.prixUnitaire
function modifie(stock) {
  const b = brouillons.value[stock.id]
  return !!b && modifieBrouillon(b, stock)
}
const lignesModifiees = computed(() => stocks.value.filter(modifie))

function ajuster(stock, delta) {
  const b = brouillons.value[stock.id]
  b.quantite = Math.max(0, (Number(b.quantite) || 0) + delta)
}

// Statut que prendra la ligne une fois enregistrée (aperçu pendant la saisie)
function statutPrevu(stock) {
  const q = Number(brouillons.value[stock.id]?.quantite)
  if (!modifie(stock) || !Number.isFinite(q)) return stock.statut
  return q <= 0 ? 'rupture' : q <= seuil.value ? 'limite' : 'ok'
}
// Seuil « stock bas » réglé par l'administrateur (le serveur recalcule de toute façon le statut)
const seuil = ref(5)
getParametresPublics().then((p) => { seuil.value = Number(p.seuil_stock_limite?.valeur) || 5 }).catch(() => {})

function annulerTout() {
  stocks.value.forEach((s) => { brouillons.value[s.id] = { quantite: s.quantite, prixUnitaire: s.prixUnitaire } })
}

async function enregistrerTout() {
  erreur.value = ''
  message.value = ''
  const lignes = lignesModifiees.value.map((s) => ({ id: s.id, nom: s.medicament.nom, quantite: Number(brouillons.value[s.id].quantite), prixUnitaire: Number(brouillons.value[s.id].prixUnitaire) }))
  const invalide = lignes.find((l) => !Number.isInteger(l.quantite) || l.quantite < 0 || !Number.isInteger(l.prixUnitaire) || l.prixUnitaire < 1)
  if (invalide) { erreur.value = `${invalide.nom} : quantité (entier ≥ 0) ou prix (entier ≥ 1 FCFA) invalide.`; return }

  enregistrementGroupe.value = true
  try {
    const majs = await majStocksGroupee(lignes)
    majs.forEach((maj) => {
      const i = stocks.value.findIndex((s) => s.id === maj.id)
      if (i !== -1) stocks.value[i] = maj
      brouillons.value[maj.id] = { quantite: maj.quantite, prixUnitaire: maj.prixUnitaire }
    })
    const ruptures = majs.filter((m) => m.statut === 'rupture').length
    message.value = `${majs.length} ligne(s) enregistrée(s).` + (ruptures ? ` ${ruptures} en rupture.` : '')
  } catch (e) {
    erreur.value = e.message
  } finally {
    enregistrementGroupe.value = false
  }
}

// Entrée dans une quantité : passe à la ligne suivante (saisie d'inventaire au clavier)
async function suivant(index) {
  await nextTick()
  const champs = document.querySelectorAll('.rapide input.qte')
  const prochain = champs[index + 1]
  if (prochain) { prochain.focus(); prochain.select() } else champs[index]?.blur()
}

// Ne pas perdre une saisie en quittant la page
onBeforeRouteLeave(() => !lignesModifiees.value.length || window.confirm('Des modifications de stock ne sont pas enregistrées. Quitter quand même ?'))
const avantFermeture = (e) => { if (lignesModifiees.value.length) { e.preventDefault(); e.returnValue = '' } }
window.addEventListener('beforeunload', avantFermeture)
onBeforeUnmount(() => window.removeEventListener('beforeunload', avantFermeture))

async function enregistrer(stock) {
  const b = brouillons.value[stock.id]
  const quantite = Number(b.quantite)
  const prixUnitaire = Number(b.prixUnitaire)
  erreur.value = ''
  message.value = ''
  if (!Number.isInteger(quantite) || quantite < 0) { erreur.value = 'La quantité doit être un nombre entier positif.'; return }
  if (!Number.isInteger(prixUnitaire) || prixUnitaire < 1) { erreur.value = 'Le prix doit être un nombre entier (FCFA).'; return }

  enregistrement.value = stock.id
  try {
    const maj = await majStock(stock.id, { quantite, prixUnitaire })
    const index = stocks.value.findIndex((s) => s.id === stock.id)
    stocks.value[index] = maj
    brouillons.value[stock.id] = { quantite: maj.quantite, prixUnitaire: maj.prixUnitaire }
    message.value = `${maj.medicament.nom} : stock enregistré (${libelles[maj.statut].toLowerCase()}).`
  } catch (e) {
    erreur.value = e.message
  } finally {
    enregistrement.value = null
  }
}

async function retirer(stock) {
  if (!window.confirm(`Retirer « ${stock.medicament.nom} » de votre catalogue ? Les clients ne le verront plus chez vous.`)) return
  erreur.value = ''
  try {
    await retirerStock(stock.id)
    stocks.value = stocks.value.filter((s) => s.id !== stock.id)
    message.value = `${stock.medicament.nom} retiré du catalogue.`
  } catch (e) {
    erreur.value = e.message
  }
}

async function ouvrirAjout() {
  fenetreAjout.value = true
  choix.value = null
  nouveauPrix.value = ''
  nouvelleQuantite.value = ''
  erreurAjout.value = ''
  rechercheCatalogue.value = ''
  await chercherCatalogue()
}

async function chercherCatalogue() {
  try {
    catalogue.value = await getCatalogue(rechercheCatalogue.value)
  } catch (e) {
    erreurAjout.value = e.message
  }
}

async function confirmerAjout() {
  erreurAjout.value = ''
  const prix = Number(nouveauPrix.value)
  const quantite = Number(nouvelleQuantite.value)
  if (!choix.value) { erreurAjout.value = 'Choisissez un médicament.'; return }
  if (!Number.isInteger(prix) || prix < 1) { erreurAjout.value = 'Indiquez un prix en FCFA.'; return }
  if (!Number.isInteger(quantite) || quantite < 0) { erreurAjout.value = 'Indiquez la quantité en stock.'; return }
  try {
    const cree = await ajouterStock({ medicament: choix.value.id, prixUnitaire: prix, quantite })
    fenetreAjout.value = false
    message.value = `${cree.medicament.nom} ajouté à votre catalogue.`
    await charger()
  } catch (e) {
    erreurAjout.value = e.message
  }
}

let delai = null
watch(recherche, () => { clearTimeout(delai); delai = setTimeout(charger, 300) })
watch(rechercheCatalogue, () => { clearTimeout(delai); delai = setTimeout(chercherCatalogue, 300) })
watch(statut, (valeur) => {
  router.replace({ query: valeur ? { statut: valeur } : {} })
  charger()
})
onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Catalogue et stocks</h1>
        <p>Les clients voient vos prix et vos disponibilités en temps réel.</p>
      </div>
      <div class="actions-tete">
        <button type="button" class="pro-btn pro-btn--ghost" @click="fenetreImport = true">📥 Importer un fichier Excel</button>
        <button type="button" class="pro-btn" @click="ouvrirAjout">+ Ajouter un médicament</button>
      </div>
    </header>
    <ProImportStocks v-if="fenetreImport" @fermer="fenetreImport = false" @importe="apresImport" />

    <div class="toolbar">
      <input v-model="recherche" class="pro-input" type="search" placeholder="Rechercher (nom, DCI, code-barres)" aria-label="Rechercher dans mes stocks" />
      <div class="pro-chips" role="group" aria-label="Filtrer par statut">
        <button v-for="s in statuts" :key="s.value" type="button" :class="{ active: statut === s.value }" :aria-pressed="statut === s.value" @click="statut = s.value">{{ s.label }}</button>
      </div>
      <div class="pro-chips vue" role="group" aria-label="Affichage">
        <button type="button" :class="{ active: !modeRapide }" :aria-pressed="!modeRapide" @click="modeRapide = false">Fiches</button>
        <button type="button" :class="{ active: modeRapide }" :aria-pressed="modeRapide" @click="modeRapide = true">⚡ Mise à jour rapide</button>
      </div>
    </div>
    <p v-if="modeRapide && stocks.length" class="astuce">Tapez la nouvelle quantité puis <kbd>Entrée</kbd> pour passer au médicament suivant. Enregistrez tout à la fin.</p>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
    <p v-if="message" class="pro-success" role="status">{{ message }}</p>

    <div v-if="etat === 'loading'" class="list" aria-busy="true"><div v-for="i in 4" :key="i" class="pro-card pro-skeleton"></div></div>
    <p v-else-if="etat === 'ready' && !stocks.length" class="pro-card pro-empty">
      {{ recherche || statut ? 'Aucun médicament ne correspond.' : 'Votre catalogue est vide. Ajoutez vos médicaments pour recevoir des réservations.' }}
    </p>

    <!-- Mode rapide : une ligne par médicament -->
    <div v-else-if="etat === 'ready' && modeRapide" class="pro-card rapide">
      <div class="rapide__tete" aria-hidden="true"><span>Médicament</span><span>Quantité</span><span>Prix (FCFA)</span></div>
      <div v-for="(s, i) in stocks" :key="s.id" class="rapide__ligne" :class="{ modifiee: modifie(s) }">
        <div class="rapide__nom">
          <strong>{{ s.medicament.nom }}</strong>
          <small>{{ s.medicament.dosage }} · <span v-if="s.medicament.valide === false" class="pro-tag tone-warning" title="Nouveau médicament : visible des clients après validation par l’équipe Bikis">En attente</span> <span class="pro-tag" :class="`tone-${tons[statutPrevu(s)]}`">{{ libelles[statutPrevu(s)] }}</span></small>
        </div>
        <span class="qty">
          <button type="button" :aria-label="`${s.medicament.nom} : retirer une boîte`" @click="ajuster(s, -1)">−</button>
          <input v-model.number="brouillons[s.id].quantite" class="pro-input qte" type="number" min="0" inputmode="numeric" enterkeyhint="next" :aria-label="`${s.medicament.nom} : quantité`" @focus="$event.target.select()" @keydown.enter.prevent="suivant(i)" />
          <button type="button" :aria-label="`${s.medicament.nom} : ajouter une boîte`" @click="ajuster(s, 1)">+</button>
          <button type="button" class="dix" :aria-label="`${s.medicament.nom} : ajouter 10 boîtes`" @click="ajuster(s, 10)">+10</button>
        </span>
        <input v-model.number="brouillons[s.id].prixUnitaire" class="pro-input prix" type="number" min="1" inputmode="numeric" :aria-label="`${s.medicament.nom} : prix unitaire`" />
      </div>
    </div>

    <div v-else-if="etat === 'ready'" class="list">
      <article v-for="s in stocks" :key="s.id" class="pro-card stock" :class="`stock--${s.statut}`">
        <div class="stock__info">
          <strong>{{ s.medicament.nom }}</strong>
          <small>{{ s.medicament.dci }} · {{ s.medicament.dosage }} · {{ s.medicament.forme }}<template v-if="s.medicament.ordonnance"> · sur ordonnance</template></small>
          <span class="pro-tag" :class="`tone-${tons[s.statut]}`">{{ libelles[s.statut] }}</span>
        </div>

        <form class="stock__edit" @submit.prevent="enregistrer(s)">
          <label class="pro-label">Quantité (boîtes)
            <span class="qty">
              <button type="button" aria-label="Retirer une boîte" @click="ajuster(s, -1)">−</button>
              <input v-model.number="brouillons[s.id].quantite" class="pro-input" type="number" min="0" inputmode="numeric" />
              <button type="button" aria-label="Ajouter une boîte" @click="ajuster(s, 1)">+</button>
            </span>
          </label>
          <label class="pro-label">Prix unitaire (FCFA)
            <input v-model.number="brouillons[s.id].prixUnitaire" class="pro-input" type="number" min="1" inputmode="numeric" />
          </label>
          <div class="stock__actions">
            <button type="submit" class="pro-btn pro-btn--small" :disabled="!modifie(s) || enregistrement === s.id">{{ enregistrement === s.id ? 'Enregistrement…' : 'Enregistrer' }}</button>
            <button type="button" class="link-danger" @click="retirer(s)">Retirer</button>
          </div>
        </form>
      </article>
    </div>

    <!-- Barre d'enregistrement groupé (visible dès qu'une ligne est modifiée) -->
    <div v-if="lignesModifiees.length" class="barre-enregistrer" role="region" aria-label="Modifications non enregistrées">
      <span><strong>{{ lignesModifiees.length }}</strong> modification(s) non enregistrée(s)</span>
      <button type="button" class="pro-btn pro-btn--ghost pro-btn--small" :disabled="enregistrementGroupe" @click="annulerTout">Annuler</button>
      <button type="button" class="pro-btn pro-btn--small" :disabled="enregistrementGroupe" @click="enregistrerTout">{{ enregistrementGroupe ? 'Enregistrement…' : 'Tout enregistrer' }}</button>
    </div>

    <!-- Ajout d'un médicament de la base Bikis -->
    <div v-if="fenetreAjout" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="ajout-titre" @click.self="fenetreAjout = false">
      <form class="pro-modal__box" @submit.prevent="confirmerAjout">
        <h2 id="ajout-titre">Ajouter un médicament</h2>
        <input v-model="rechercheCatalogue" class="pro-input" type="search" placeholder="Nom, DCI ou code-barres" aria-label="Rechercher dans la base Bikis" />
        <div class="catalogue">
          <button v-for="m in catalogue" :key="m.id" type="button" class="catalogue__item" :class="{ active: choix?.id === m.id }" @click="choix = m">
            <strong>{{ m.nom }}</strong><small>{{ m.dci }} · {{ m.dosage }} · {{ m.forme }}</small>
          </button>
          <p v-if="!catalogue.length" class="muted">Aucun médicament à ajouter (déjà tous dans votre catalogue, ou aucun résultat).</p>
        </div>
        <template v-if="choix">
          <label class="pro-label">Prix unitaire (FCFA)<input v-model="nouveauPrix" class="pro-input" type="number" min="1" inputmode="numeric" /></label>
          <label class="pro-label">Quantité en stock<input v-model="nouvelleQuantite" class="pro-input" type="number" min="0" inputmode="numeric" /></label>
        </template>
        <p v-if="erreurAjout" class="pro-error" role="alert">{{ erreurAjout }}</p>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" @click="fenetreAjout = false">Annuler</button>
          <button type="submit" class="pro-btn" :disabled="!choix">Ajouter</button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.toolbar { display: grid; gap: 10px; margin-bottom: 16px; }
.actions-tete { display: flex; flex-wrap: wrap; gap: 8px; }
.list { display: grid; gap: 12px; }
.stock { display: grid; gap: 12px; }
.stock--rupture { border-color: var(--color-danger); }
.stock--limite { border-color: var(--color-accent); }
.stock__info { display: grid; gap: 4px; justify-items: start; }
.stock__info strong { font-size: 15px; }
.stock__info small { color: var(--color-text-muted); font-size: 12px; }
.stock__edit { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-items: end; }
.qty { display: flex; gap: 4px; }
.qty button { flex-shrink: 0; width: 44px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-surface); color: var(--color-primary); font-size: 20px; font-weight: 800; cursor: pointer; }
.qty input { min-width: 0; text-align: center; }
.stock__actions { display: flex; grid-column: 1 / -1; align-items: center; gap: 12px; }
.link-danger { border: 0; background: none; color: var(--color-danger); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
.muted { margin: 0; color: var(--color-text-muted); font-size: 13px; }
.catalogue { display: grid; gap: 6px; max-height: 260px; overflow: auto; }
.catalogue__item { display: grid; gap: 2px; padding: 10px 12px; border: 1px solid var(--color-border); border-radius: 10px; background: var(--color-bg); color: var(--color-text); text-align: left; cursor: pointer; }
.catalogue__item small { color: var(--color-text-muted); font-size: 12px; }
.catalogue__item.active { border-color: var(--color-primary); background: var(--color-primary-light); }
.astuce { margin: -6px 0 12px; color: var(--color-text-muted); font-size: 13px; }
kbd { padding: 1px 6px; border: 1px solid var(--color-border); border-radius: 4px; font-size: 12px; }
.rapide { display: grid; padding: 4px 16px; }
.rapide__tete { display: none; }
.rapide__ligne { display: grid; grid-template-columns: 1fr auto; gap: 8px 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--color-border); }
.rapide__ligne:last-child { border-bottom: 0; }
.rapide__ligne.modifiee { margin: 0 -16px; padding-right: 16px; padding-left: 13px; border-left: 3px solid var(--color-accent); background: color-mix(in srgb, var(--color-accent) 8%, transparent); }
.rapide__nom { display: grid; grid-column: 1 / -1; gap: 2px; min-width: 0; }
.rapide__nom strong { overflow: hidden; font-size: 14px; text-overflow: ellipsis; white-space: nowrap; }
.rapide__nom small { color: var(--color-text-muted); font-size: 12px; }
.rapide__nom .pro-tag { min-height: 20px; padding: 0 8px; font-size: 11px; }
.rapide .qty input { width: 72px; min-height: 40px; }
.rapide .qty button { width: 40px; min-height: 40px; }
.rapide .qty .dix { width: 48px; font-size: 13px; }
.rapide .prix { width: 110px; min-height: 40px; }
.barre-enregistrer { position: sticky; bottom: 76px; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 14px; padding: 12px 16px; border: 1px solid var(--color-primary); border-radius: 14px; background: var(--color-surface); box-shadow: 0 6px 24px rgb(0 0 0 / 15%); }
.barre-enregistrer span { margin-right: auto; font-size: 14px; }
@media (min-width: 900px) {
  .barre-enregistrer { bottom: 16px; }
  .rapide__tete { display: grid; grid-template-columns: minmax(0, 1fr) 260px 130px; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--color-border); color: var(--color-text-muted); font-size: 12px; font-weight: 800; text-transform: uppercase; }
  .rapide__ligne { grid-template-columns: minmax(0, 1fr) 260px 130px; gap: 12px; }
  .rapide__nom { grid-column: auto; }
  .toolbar { grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; }
  .stock { grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); align-items: center; }
  .stock__edit { grid-template-columns: 1.2fr 1fr auto; }
  .stock__actions { grid-column: auto; }
}
@media (min-width: 1400px) { .list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
