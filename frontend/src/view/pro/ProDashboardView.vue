<script setup>
import { inject, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getReservationParCode, getReservationsPro, getTableauDeBord } from '../../services/proService'
import { formatFcfa } from '../../utils/formatFcfa'
import ProStatistiques from './ProStatistiques.vue'

const router = useRouter()
const { officine } = inject('pro')

const stats = ref(null)
const demandes = ref([])
const erreur = ref('')
const code = ref('')
const erreurCode = ref('')
const rechercheCode = ref(false)

async function charger() {
  erreur.value = ''
  try {
    const [tableau, aTraiter] = await Promise.all([getTableauDeBord(), getReservationsPro('a-traiter')])
    stats.value = tableau
    demandes.value = aTraiter.slice(0, 5)
  } catch (e) {
    erreur.value = e.message
  }
}

// Au comptoir : le client donne son code -> on ouvre directement sa réservation
async function ouvrirParCode() {
  erreurCode.value = ''
  if (code.value.trim().length < 4) { erreurCode.value = 'Saisissez le code de retrait du client.'; return }
  rechercheCode.value = true
  try {
    const reservation = await getReservationParCode(code.value)
    router.push({ name: 'pro-reservation-detail', params: { id: reservation.id } })
  } catch (e) {
    erreurCode.value = e.message === 'Élément introuvable.' ? 'Aucune réservation avec ce code dans votre pharmacie.' : e.message
  } finally {
    rechercheCode.value = false
  }
}

function depuis(iso) {
  const minutes = Math.round((Date.now() - new Date(iso)) / 60000)
  if (minutes < 1) return 'à l’instant'
  if (minutes < 60) return `il y a ${minutes} min`
  const heures = Math.round(minutes / 60)
  return heures < 24 ? `il y a ${heures} h` : new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
}

onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Bonjour 👋</h1>
        <p>
          {{ officine?.nom ?? 'Votre pharmacie' }} ·
          <strong :class="officine?.ouverte ? 'ouvert' : 'ferme'">{{ officine?.estDeGarde ? 'De garde' : officine?.ouverte ? 'Ouverte' : 'Fermée' }}</strong>
        </p>
      </div>
      <button type="button" class="pro-btn pro-btn--ghost pro-btn--small" @click="charger">Actualiser</button>
    </header>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>

    <div class="stats">
      <RouterLink :to="{ name: 'pro-reservations' }" class="pro-card stat stat--alert">
        <span>À traiter</span><strong>{{ stats?.reservations.attente ?? '–' }}</strong>
      </RouterLink>
      <RouterLink :to="{ name: 'pro-reservations', query: { filtre: 'en-cours' } }" class="pro-card stat">
        <span>En préparation</span><strong>{{ stats?.reservations.acceptee ?? '–' }}</strong>
      </RouterLink>
      <RouterLink :to="{ name: 'pro-reservations', query: { filtre: 'en-cours' } }" class="pro-card stat">
        <span>Prêtes (attendent le client)</span><strong>{{ stats?.reservations.prete ?? '–' }}</strong>
      </RouterLink>
      <RouterLink :to="{ name: 'pro-stocks', query: { statut: 'rupture' } }" class="pro-card stat" :class="{ 'stat--danger': stats?.stocks.rupture }">
        <span>Ruptures / stock bas</span><strong>{{ stats ? `${stats.stocks.rupture} / ${stats.stocks.limite}` : '–' }}</strong>
      </RouterLink>
    </div>

    <div class="grid">
      <section class="pro-card">
        <h2>Retrait au comptoir</h2>
        <p class="hint">Le client vous donne son code de retrait.</p>
        <form class="code-form" @submit.prevent="ouvrirParCode">
          <input v-model="code" class="pro-input code-input" type="text" maxlength="12" placeholder="Ex : AB3K9P" autocomplete="off" autocapitalize="characters" aria-label="Code de retrait" />
          <button type="submit" class="pro-btn" :disabled="rechercheCode">Ouvrir</button>
        </form>
        <p v-if="erreurCode" class="code-error" role="alert">{{ erreurCode }}</p>
        <p class="hint">Récupérées aujourd’hui : <strong>{{ stats?.reservations.recupereesAujourdhui ?? 0 }}</strong></p>
      </section>

      <section class="pro-card">
        <div class="card-head">
          <h2>Demandes à traiter</h2>
          <RouterLink :to="{ name: 'pro-reservations' }">Tout voir</RouterLink>
        </div>
        <p v-if="!demandes.length" class="pro-empty">Aucune demande en attente. 👍</p>
        <RouterLink v-for="demande in demandes" :key="demande.id" :to="{ name: 'pro-reservation-detail', params: { id: demande.id } }" class="demande">
          <span>
            <strong>{{ demande.medicaments.map((m) => `${m.nom} ×${m.quantite}`).join(', ') }}</strong>
            <small>{{ demande.client.nom ?? 'Client' }} · {{ depuis(demande.creeLe) }}<template v-if="demande.avecOrdonnance"> · 📄 ordonnance</template></small>
          </span>
          <b>{{ formatFcfa(demande.total) }}</b>
        </RouterLink>
      </section>
    </div>

    <ProStatistiques />
  </section>
</template>

<style scoped>
.ouvert { color: var(--color-primary); }
.ferme { color: var(--color-danger); }
.stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.stat { display: grid; gap: 6px; color: var(--color-text); text-decoration: none; }
.stat span { color: var(--color-text-muted); font-size: 13px; font-weight: 700; }
.stat strong { font-size: 28px; }
.stat--alert { border-color: var(--color-accent); }
.stat--danger strong { color: var(--color-danger); }
.grid { display: grid; gap: 16px; }
.hint { margin: 0 0 10px; color: var(--color-text-muted); font-size: 13px; }
.code-form { display: flex; gap: 8px; margin-bottom: 8px; }
.code-input { font-size: 18px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
.code-error { margin: 0 0 10px; color: var(--color-danger); font-size: 13px; font-weight: 700; }
.card-head { display: flex; align-items: baseline; justify-content: space-between; }
.card-head a { color: var(--color-primary); font-size: 13px; font-weight: 800; }
.demande { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 0; border-top: 1px solid var(--color-border); color: var(--color-text); text-decoration: none; }
.demande span { display: grid; gap: 3px; min-width: 0; }
.demande strong { overflow: hidden; font-size: 14px; text-overflow: ellipsis; white-space: nowrap; }
.demande small { color: var(--color-text-muted); font-size: 12px; }
.demande b { flex-shrink: 0; font-size: 14px; }
@media (min-width: 900px) {
  .stats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); align-items: start; }
}
</style>
