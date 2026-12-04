<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getAlternatives, getDisponibilite, getFicheMedicament } from '../services/produitService'
import { formatFcfa } from '../utils/formatFcfa'

const route = useRoute()
const router = useRouter()
const produit = ref(null)
const pharmacies = ref([])
const alternatives = ref([])
const isLoading = ref(true)
const errorMessage = ref('')
const locationAvailable = ref(false)
let activeLoad = 0
let active = true

const isFromScan = computed(() => route.query.origin === 'scan')
const sortedPharmacies = computed(() => [...pharmacies.value].sort((first, second) => (
  locationAvailable.value
    ? (first.distanceKm ?? Infinity) - (second.distanceKm ?? Infinity)
    : first.prixUnitaire - second.prixUnitaire
)))
const nearestPharmacies = computed(() => sortedPharmacies.value.slice(0, 3))
const lowestPrice = computed(() => {
  if (!pharmacies.value.length) return null
  return Math.min(...pharmacyPrices.value)
})
const pharmacyPrices = computed(() => pharmacies.value.map((pharmacy) => pharmacy.prixUnitaire))

async function loadProduct() {
  const loadId = ++activeLoad
  isLoading.value = true
  errorMessage.value = ''
  produit.value = null
  try {
    const [product, availability, productAlternatives] = await Promise.all([
      getFicheMedicament(String(route.params.code)),
      getDisponibilite(String(route.params.code)),
      getAlternatives(String(route.params.code)),
    ])
    if (!active || loadId !== activeLoad) return
    produit.value = product
    pharmacies.value = availability
    alternatives.value = productAlternatives
  } catch (error) {
    if (!active || loadId !== activeLoad) return
    errorMessage.value = error.message || 'La fiche du médicament est temporairement indisponible.'
  } finally {
    if (active && loadId === activeLoad) isLoading.value = false
  }
}

function goBack() {
  if (router.options.history.state.back) router.back()
  else router.push(isFromScan.value ? { name: 'scan-produit' } : { name: 'recherche-resultats' })
}

function showAllPharmacies() {
  router.push({ name: 'recherche-resultats', query: { q: `${produit.value.nom} ${produit.value.dosage}` } })
}

function openAlternative(alternative) {
  router.push({ name: 'produit-detail', params: { code: alternative.id } })
}

function retry() {
  loadProduct()
}

function checkLocation() {
  if (!navigator.geolocation) return
  navigator.geolocation.getCurrentPosition(
    ({ coords }) => { locationAvailable.value = Number.isFinite(coords.latitude) },
    () => { locationAvailable.value = false },
    { timeout: 3000, maximumAge: 300000 },
  )
}

watch(() => route.params.code, loadProduct, { immediate: true })
onMounted(checkLocation)
onBeforeUnmount(() => {
  active = false
  activeLoad += 1
})
</script>

<template>
  <main class="page product-page">
    <div class="page__content">
      <header class="product-header">
        <button class="back-button" type="button" aria-label="Retour" @click="goBack">‹</button>
        <h1>{{ produit?.nomCommercial ?? 'Fiche médicament' }}</h1>
      </header>

      <section v-if="isLoading" class="product-skeleton surface" aria-label="Chargement du produit">
        <span class="skeleton skeleton-tag"></span><span class="skeleton skeleton-title"></span><span class="skeleton"></span><span class="skeleton"></span><span class="skeleton skeleton-block"></span><span class="skeleton skeleton-block"></span>
      </section>

      <section v-else-if="errorMessage" class="not-found surface" role="alert">
        <h2>Impossible de charger la fiche</h2>
        <p>{{ errorMessage }}</p>
        <button class="primary-button" type="button" @click="retry">Réessayer</button>
      </section>

      <section v-else-if="!produit" class="not-found surface">
        <h2>Produit introuvable</h2>
        <p>Ce code ne correspond à aucun médicament de notre base pour le moment.</p>
        <button v-if="isFromScan" class="primary-button" type="button" @click="router.push({ name: 'scan-produit' })">Scanner à nouveau</button>
        <button v-if="isFromScan" class="secondary-button" type="button" @click="router.push({ name: 'scan-produit', query: { mode: 'manual' } })">Saisir un autre code</button>
        <button v-else class="primary-button" type="button" @click="router.push({ name: 'recherche-resultats' })">Retour aux résultats</button>
      </section>

      <template v-else>
        <article class="product-card surface">
          <span class="prescription-badge" :class="{ 'prescription-badge--required': produit.ordonnance }">{{ produit.ordonnance ? 'Sur ordonnance' : 'Sans ordonnance' }}</span>
          <h2>{{ produit.nomCommercial }}</h2>
          <p class="active-ingredient">{{ produit.dci }} · {{ produit.dosage }}</p>

          <dl class="product-facts">
            <div><dt>Forme</dt><dd>{{ produit.forme }}</dd></div>
            <div><dt>Conditionnement</dt><dd>{{ produit.conditionnement }}</dd></div>
            <div><dt>Laboratoire / fabricant</dt><dd>{{ produit.laboratoire }}</dd></div>
          </dl>

          <small class="product-code">Code lu : {{ produit.code }}</small>
        </article>

        <p class="medical-warning">Information indicative. Suivez toujours votre ordonnance et l'avis de votre médecin ou de votre pharmacien.</p>

        <section v-if="produit.notice" class="medical-sections" aria-label="Informations médicales">
          <details class="medical-section" open>
            <summary>À quoi ça sert</summary>
            <p>{{ produit.notice.indications }}</p>
          </details>
          <details class="medical-section">
            <summary>Posologie</summary>
            <dl class="dosage-details">
              <div><dt>Adulte</dt><dd>{{ produit.notice.posologie.adulte }}</dd></div>
              <div><dt>Enfant</dt><dd>{{ produit.notice.posologie.enfant }}</dd></div>
              <div><dt>Fréquence</dt><dd>{{ produit.notice.posologie.frequence }}</dd></div>
              <div><dt>Intervalle minimal</dt><dd>{{ produit.notice.posologie.intervalleMin }}</dd></div>
              <div><dt>Durée maximale</dt><dd>{{ produit.notice.posologie.dureeMax }}</dd></div>
              <div><dt>Dose maximale par jour</dt><dd>{{ produit.notice.posologie.doseMaxJour }}</dd></div>
              <div><dt>Repas</dt><dd>{{ produit.notice.posologie.repas }}</dd></div>
            </dl>
          </details>
          <details class="medical-section">
            <summary>Mode d’administration</summary>
            <p>{{ produit.notice.administration }}</p>
          </details>
          <details class="medical-section">
            <summary>Précautions et contre-indications</summary>
            <p><strong>Précautions</strong></p><ul><li v-for="item in produit.notice.precautions" :key="item">{{ item }}</li></ul>
            <p><strong>Contre-indications</strong></p><ul><li v-for="item in produit.notice.contreIndications" :key="item">{{ item }}</li></ul>
            <p class="professional-advice">Se fait uniquement sur avis d'un médecin ou d'un pharmacien.</p>
          </details>
          <details class="medical-section">
            <summary>Effets indésirables et signes d’alerte</summary>
            <ul><li v-for="item in produit.notice.effetsIndesirables" :key="item">{{ item }}</li></ul>
            <p><strong>Consultez rapidement un médecin si…</strong> {{ produit.notice.signesAlerte }}</p>
          </details>
          <details class="medical-section">
            <summary>Interactions principales</summary>
            <ul><li v-for="item in produit.notice.interactions" :key="item">{{ item }}</li></ul>
          </details>
          <details class="medical-section">
            <summary>Conservation</summary>
            <p>{{ produit.notice.conservation }}</p>
          </details>
          <details class="medical-section">
            <summary>En cas de surdosage</summary>
            <p>{{ produit.notice.surdosage }}</p>
            <p><strong>Consultez immédiatement un médecin ou un pharmacien.</strong></p>
          </details>
        </section>

        <section class="availability-section">
          <h2>Disponibilité et prix</h2>
          <div v-if="pharmacies.length" class="availability-summary surface">
            <strong>Disponible dans {{ pharmacies.length }} pharmacie{{ pharmacies.length === 1 ? '' : 's' }}</strong>
            <strong v-if="lowestPrice !== null">À partir de {{ formatFcfa(lowestPrice) }}</strong>
          </div>
          <div v-if="pharmacies.length" class="availability-list">
            <article v-for="pharmacy in nearestPharmacies" :key="pharmacy.id" class="availability-card surface">
              <div class="availability-card__top"><strong>{{ pharmacy.name }}</strong><span class="stock-badge" :class="pharmacy.stock === 'limite' ? 'stock-badge--limited' : 'stock-badge--available'">{{ pharmacy.stock === 'limite' ? 'Stock limité' : 'En stock' }}</span></div>
              <p v-if="locationAvailable && pharmacy.distanceKm != null">{{ pharmacy.distanceKm.toFixed(1) }} km</p>
              <strong class="availability-price">{{ formatFcfa(pharmacy.prixUnitaire) }}</strong>
            </article>
            <button class="primary-button all-pharmacies" type="button" @click="showAllPharmacies">Voir toutes les pharmacies</button>
          </div>
          <div v-else class="no-availability surface"><strong>Indisponible pour le moment</strong></div>
        </section>

        <section v-if="alternatives.length" class="alternatives-section">
          <h2>Alternatives et génériques</h2>
          <p class="alternatives-note">Même principe actif, à confirmer avec votre pharmacien.</p>
          <div class="alternatives-rail">
            <button v-for="alternative in alternatives" :key="alternative.id" class="alternative-card surface" type="button" @click="openAlternative(alternative)">
              <strong>{{ alternative.nomCommercial }}</strong>
              <span>{{ alternative.dosage }}</span>
              <span class="alternative-type">{{ alternative.typeAlternative }}</span>
              <span class="alternative-price">{{ alternative.prixMinimum === null ? 'Prix à confirmer' : `À partir de ${formatFcfa(alternative.prixMinimum)}` }}</span>
            </button>
          </div>
        </section>

        <p class="price-disclaimer">Prix indicatifs, confirmés par la pharmacie.</p>

        <div class="product-actions">
          <button class="primary-button" type="button" @click="router.push({ name: 'scan-produit' })">Scanner un autre produit</button>
          <button class="secondary-button" type="button" @click="router.push({ name: 'home' })">Retour à l'accueil</button>
        </div>
      </template>
    </div>
  </main>
</template>

<style scoped>
.product-page { text-align: left; }.product-header { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }.product-header h1 { margin: 0; color: var(--color-primary); font-size: 22px; font-weight: 800; }.back-button { width: 44px; height: 44px; border: 1px solid var(--color-border); border-radius: 12px; background: var(--color-surface); color: var(--color-primary); font-size: 30px; line-height: 1; cursor: pointer; }
.product-card { display: grid; gap: 14px; padding: 18px; }.prescription-badge { width: fit-content; padding: 7px 11px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: 12px; font-weight: 800; }.prescription-badge--required { background: #f4e7c8; color: #554014; }.product-card h2 { margin: 0; color: var(--color-text); font-size: 25px; font-weight: 800; line-height: 1.2; }.active-ingredient { margin-top: -9px; color: var(--color-text-muted); font-size: 14px; }
.product-facts { display: grid; gap: 10px; margin: 0; padding: 14px 0; border-top: 1px solid var(--color-border); border-bottom: 1px solid var(--color-border); }.product-facts div { display: grid; grid-template-columns: 1fr 1.2fr; gap: 10px; }.product-facts dt { color: var(--color-text-muted); font-size: 12px; }.product-facts dd { margin: 0; color: var(--color-text); font-size: 13px; font-weight: 700; }.product-section { display: grid; gap: 5px; }.product-section h3 { margin: 0; color: var(--color-primary); font-size: 14px; font-weight: 800; }.product-section p { color: var(--color-text); font-size: 13px; line-height: 1.5; }.product-section strong { color: var(--color-text); font-size: 12px; line-height: 1.45; }.product-code { padding-top: 5px; color: var(--color-text-muted); font-size: 11px; }
.product-actions { display: grid; gap: 10px; margin-top: 14px; }.primary-button, .secondary-button { display: grid; min-height: 48px; place-items: center; padding: 12px; border-radius: var(--radius-sm); font: inherit; font-size: 14px; font-weight: 800; text-align: center; cursor: pointer; }.primary-button { border: 0; background: var(--color-primary); color: #fff; }.secondary-button { border: 1px solid var(--color-primary); background: var(--color-surface); color: var(--color-primary); }
.medical-warning { margin: 12px 0; padding: 12px; border-left: 3px solid var(--color-accent); border-radius: var(--radius-sm); background: color-mix(in srgb, var(--color-accent) 16%, var(--color-bg)); color: var(--color-text); font-size: 12px; line-height: 1.5; }.medical-sections { display: grid; gap: 8px; }.medical-section { overflow: hidden; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface); }.medical-section summary { display: flex; min-height: 48px; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; color: var(--color-primary); font-size: 14px; font-weight: 800; cursor: pointer; list-style: none; }.medical-section summary::-webkit-details-marker { display: none; }.medical-section summary::after { content: '+'; font-size: 20px; }.medical-section[open] summary::after { content: '−'; }.medical-section > p, .medical-section > ul, .dosage-details { margin: 0; padding: 0 14px 14px; color: var(--color-text); font-size: 13px; line-height: 1.5; }.medical-section > p + p { padding-top: 8px; }.medical-section > ul { display: grid; gap: 6px; padding-left: 32px; }.dosage-details { display: grid; gap: 9px; }.dosage-details div { display: grid; gap: 2px; }.dosage-details dt { color: var(--color-text-muted); font-size: 11px; font-weight: 800; }.dosage-details dd { margin: 0; }.professional-advice { font-weight: 800; }
.not-found { display: grid; gap: 12px; padding: 20px; }.not-found h2 { margin: 0; color: var(--color-primary); font-size: 20px; }.not-found p { color: var(--color-text-muted); font-size: 13px; line-height: 1.5; }.skeleton { display: block; height: 14px; border-radius: 8px; background: linear-gradient(90deg, #e7ede8 25%, #f3f6f2 45%, #e7ede8 65%); background-size: 240% 100%; animation: shimmer 1.2s ease-in-out infinite; }.product-skeleton { display: grid; gap: 16px; padding: 20px; }.skeleton-tag { width: 120px; height: 28px; }.skeleton-title { width: 70%; height: 28px; }.skeleton-block { height: 72px; }@keyframes shimmer { to { background-position: -200% 0; } }
.availability-section, .alternatives-section { display: grid; gap: 10px; margin-top: 22px; }.availability-section > h2, .alternatives-section > h2 { margin: 0; color: var(--color-primary); font-size: 18px; font-weight: 800; }.availability-summary { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 7px 14px; padding: 14px; color: var(--color-text); font-size: 13px; }.availability-summary strong:last-child { color: var(--color-primary); }.availability-list { display: grid; gap: 8px; }.availability-card { display: grid; gap: 5px; padding: 13px; }.availability-card__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }.availability-card__top > strong { color: var(--color-text); font-size: 13px; }.availability-card p { color: var(--color-text-muted); font-size: 12px; }.availability-price { color: var(--color-primary); font-size: 14px; }.stock-badge { display: inline-flex; min-height: 26px; align-items: center; padding: 4px 8px; border-radius: var(--radius-full); font-size: 10px; font-weight: 800; }.stock-badge--available { background: var(--color-primary-light); color: var(--color-primary); }.stock-badge--limited { background: color-mix(in srgb, var(--color-accent) 26%, var(--color-bg)); color: var(--color-text); }.all-pharmacies { margin-top: 2px; }.no-availability { display: grid; gap: 10px; padding: 14px; color: var(--color-text); font-size: 14px; }.alternatives-note { color: var(--color-text-muted); font-size: 12px; line-height: 1.4; }.alternatives-rail { display: flex; gap: 10px; overflow-x: auto; padding: 1px 1px 8px; scroll-snap-type: x mandatory; }.alternative-card { display: grid; flex: 0 0 min(76vw, 240px); min-height: 150px; align-content: start; gap: 7px; padding: 14px; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; scroll-snap-align: start; }.alternative-card > strong { font-size: 14px; }.alternative-card > span { color: var(--color-text-muted); font-size: 12px; }.alternative-card .alternative-type { width: fit-content; padding: 5px 8px; border-radius: var(--radius-full); background: var(--color-primary-light); color: var(--color-primary); font-size: 10px; font-weight: 800; }.alternative-card .alternative-price { color: var(--color-primary); font-weight: 800; }.price-disclaimer { margin: 20px 0 0; color: var(--color-text-muted); font-size: 12px; text-align: center; }
</style>
