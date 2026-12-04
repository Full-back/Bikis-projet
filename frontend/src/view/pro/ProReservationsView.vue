<script setup>
import { inject, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getReservationsPro, statutsPro } from '../../services/proService'
import { formatFcfa } from '../../utils/formatFcfa'

const route = useRoute()
const router = useRouter()
const { rafraichirCompteur } = inject('pro')

const filtres = [
  { value: 'a-traiter', label: 'À traiter' },
  { value: 'en-cours', label: 'En cours' },
  { value: 'terminees', label: 'Terminées' },
]
const filtre = ref(filtres.some((f) => f.value === route.query.filtre) ? route.query.filtre : 'a-traiter')
const demandes = ref([])
const etat = ref('loading') // loading | ready | error
const erreur = ref('')
let minuteur = null

async function charger({ silencieux = false } = {}) {
  if (!silencieux) etat.value = 'loading'
  try {
    demandes.value = await getReservationsPro(filtre.value)
    etat.value = 'ready'
    rafraichirCompteur()
  } catch (e) {
    erreur.value = e.message
    if (!silencieux) etat.value = 'error'
  }
}

function choisir(valeur) {
  filtre.value = valeur
  router.replace({ query: valeur === 'a-traiter' ? {} : { filtre: valeur } })
}

function quand(iso) {
  return new Date(iso).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

watch(filtre, () => charger())
onMounted(() => {
  charger()
  // Nouvelles demandes : rechargement discret toutes les 30 s
  minuteur = setInterval(() => charger({ silencieux: true }), 30000)
})
onBeforeUnmount(() => clearInterval(minuteur))
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Demandes de réservation</h1>
        <p>Acceptez ou refusez selon votre stock, puis préparez la commande.</p>
      </div>
      <button type="button" class="pro-btn pro-btn--ghost pro-btn--small" @click="charger()">Actualiser</button>
    </header>

    <div class="pro-chips filters" role="group" aria-label="Filtrer les demandes">
      <button v-for="f in filtres" :key="f.value" type="button" :class="{ active: filtre === f.value }" :aria-pressed="filtre === f.value" @click="choisir(f.value)">{{ f.label }}</button>
    </div>

    <div v-if="etat === 'loading'" class="list" aria-busy="true">
      <div v-for="i in 3" :key="i" class="pro-card pro-skeleton"></div>
    </div>

    <div v-else-if="etat === 'error'" class="pro-card">
      <p class="pro-error" role="alert">{{ erreur }}</p>
      <button type="button" class="pro-btn" @click="charger()">Réessayer</button>
    </div>

    <p v-else-if="!demandes.length" class="pro-card pro-empty">
      {{ filtre === 'a-traiter' ? 'Aucune demande en attente. Les nouvelles réservations apparaîtront ici.' : 'Aucune demande dans cette liste.' }}
    </p>

    <div v-else class="list">
      <RouterLink v-for="d in demandes" :key="d.id" :to="{ name: 'pro-reservation-detail', params: { id: d.id } }" class="pro-card demande">
        <div class="demande__top">
          <strong>N° {{ d.id }} · {{ d.client.nom ?? 'Client' }}</strong>
          <span class="pro-tag" :class="`tone-${statutsPro[d.statut]?.tone}`">{{ statutsPro[d.statut]?.label ?? d.statut }}</span>
        </div>
        <ul>
          <li v-for="m in d.medicaments" :key="m.nom">{{ m.nom }} <small>{{ m.dosage }}</small> × {{ m.quantite }}</li>
        </ul>
        <div class="demande__foot">
          <small>{{ quand(d.creeLe) }}<template v-if="d.avecOrdonnance"> · 📄 avec ordonnance</template></small>
          <b>{{ formatFcfa(d.total) }}</b>
        </div>
      </RouterLink>
    </div>
  </section>
</template>

<style scoped>
.filters { margin-bottom: 16px; }
.list { display: grid; gap: 12px; }
.demande { display: grid; gap: 8px; color: var(--color-text); text-decoration: none; }
.demande:hover { border-color: var(--color-primary); }
.demande__top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.demande__top strong { font-size: 15px; }
.demande ul { margin: 0; padding-left: 18px; font-size: 14px; }
.demande ul small { color: var(--color-text-muted); }
.demande__foot { display: flex; align-items: center; justify-content: space-between; }
.demande__foot small { color: var(--color-text-muted); font-size: 12px; }
@media (min-width: 1100px) { .list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
