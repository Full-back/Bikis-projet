<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import BottomNav from '../components/common/BottomNav.vue'
import { useReservationsStore } from '../stores/reservationsStore'
import { getReservations } from '../services/reservationsService'
import { useRappels } from '../composables/useRappels'

const router = useRouter()
const store = useReservationsStore()
const { prisesDuJour, basculerPrise } = useRappels()

const state = ref(store.charge ? 'ready' : 'loading') // loading | ready | error
const errorMessage = ref('')

// Étapes visibles par le client (dans l'ordre)
const etapes = [
  { statut: 'attente', label: 'Envoyée' },
  { statut: 'acceptee', label: 'Acceptée' },
  { statut: 'prete', label: 'Prête' },
]
const libelles = { attente: 'En attente de la pharmacie', acceptee: 'Acceptée · en préparation', prete: 'Prête à récupérer' }

const enCours = computed(() => store.reservations
  .filter((reservation) => ['attente', 'acceptee', 'prete'].includes(reservation.statut))
  // Les réservations prêtes d'abord : c'est là qu'il faut agir
  .sort((a, b) => (b.statut === 'prete') - (a.statut === 'prete') || b.creeLe.localeCompare(a.creeLe)))

function indexEtape(statut) {
  return etapes.findIndex((etape) => etape.statut === statut)
}

function resume(reservation) {
  const noms = reservation.medicaments.map((m) => m.nom)
  return noms.length > 2 ? `${noms.slice(0, 2).join(', ')} +${noms.length - 2}` : noms.join(', ')
}

function formatDate(iso) {
  return new Date(iso).toLocaleString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

async function charger() {
  if (!store.charge) state.value = 'loading'
  try {
    await getReservations('toutes', store) // met à jour le store
    state.value = 'ready'
  } catch (error) {
    errorMessage.value = error.message
    // Si on a déjà des données en cache, on les garde affichées
    state.value = store.charge ? 'ready' : 'error'
  }
}

onMounted(charger)
</script>

<template>
  <main class="page">
    <div class="page__content">
      <div class="view-heading">
        <h1>Suivi</h1>
        <p>Vos réservations en cours et vos prises du jour.</p>
      </div>

      <!-- Réservations en cours -->
      <section class="block" aria-labelledby="res-title">
        <div class="block__head">
          <h2 id="res-title">Réservations en cours</h2>
          <button type="button" class="link-button" @click="charger">Actualiser</button>
        </div>

        <div v-if="state === 'loading'" class="list" aria-busy="true">
          <div v-for="item in 2" :key="item" class="surface card card--skeleton"></div>
        </div>

        <div v-else-if="state === 'error'" class="surface empty" role="alert">
          <p>{{ errorMessage }}</p>
          <button type="button" class="primary" @click="charger">Réessayer</button>
        </div>

        <div v-else-if="!enCours.length" class="surface empty">
          <strong>Aucune réservation en cours</strong>
          <p>Cherchez un médicament puis réservez-le dans une pharmacie.</p>
          <button type="button" class="primary" @click="router.push({ name: 'pharmacies' })">Rechercher un médicament</button>
        </div>

        <div v-else class="list">
          <article v-for="reservation in enCours" :key="reservation.id" class="surface card" :class="{ 'card--ready': reservation.statut === 'prete' }">
            <div class="card__top">
              <strong>{{ reservation.pharmacie.name }}</strong>
              <span class="status">{{ libelles[reservation.statut] }}</span>
            </div>
            <p class="card__meds">{{ resume(reservation) }} · {{ Number(reservation.total).toLocaleString('fr-FR') }} FCFA</p>

            <!-- Barre de progression -->
            <ol class="steps" :aria-label="`Étape : ${libelles[reservation.statut]}`">
              <li v-for="(etape, index) in etapes" :key="etape.statut" :class="{ done: index <= indexEtape(reservation.statut) }">
                <i aria-hidden="true"></i><span>{{ etape.label }}</span>
              </li>
            </ol>

            <p v-if="reservation.statut === 'prete'" class="code">
              Code de retrait : <strong>{{ reservation.codeRetrait }}</strong>
              <small v-if="reservation.delaiRetrait">À récupérer avant {{ formatDate(reservation.delaiRetrait) }}</small>
            </p>
            <small v-else class="muted">Envoyée {{ formatDate(reservation.creeLe) }}</small>

            <div class="card__actions">
              <a v-if="reservation.pharmacie.telephone" class="secondary" :href="`tel:${reservation.pharmacie.telephone}`">Appeler</a>
              <button type="button" class="primary" @click="router.push({ name: 'reservation-detail', params: { id: reservation.id } })">Voir le détail</button>
            </div>
          </article>
        </div>
      </section>

      <!-- Prises du jour -->
      <section class="block" aria-labelledby="doses-title">
        <div class="block__head">
          <h2 id="doses-title">Prises d’aujourd’hui</h2>
          <button type="button" class="link-button" @click="router.push({ name: 'reminder' })">Gérer</button>
        </div>
        <p v-if="!prisesDuJour.length" class="surface empty">Aucun rappel aujourd’hui. Ajoutez un traitement dans « Gérer ».</p>
        <ul v-else class="list doses">
          <li v-for="prise in prisesDuJour" :key="`${prise.rappelId}-${prise.heure}`" class="surface dose" :class="{ 'dose--done': prise.prise }">
            <span class="dose__time">{{ prise.heure.replace(':', 'h') }}</span>
            <span class="dose__body"><strong>{{ prise.medicament }}</strong><small>{{ prise.dose || 'Dose non précisée' }}</small></span>
            <button type="button" class="dose__check" :aria-pressed="prise.prise" @click="basculerPrise(prise.rappelId, prise.heure)">{{ prise.prise ? '✓ Pris' : 'Marquer pris' }}</button>
          </li>
        </ul>
      </section>
    </div>
    <BottomNav />
  </main>
</template>

<style scoped>
.block { margin-bottom: 26px; }
.block__head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
.block__head h2 { margin: 0; color: var(--color-text); font-size: 17px; }
.link-button { min-height: 36px; border: 0; background: transparent; color: var(--color-primary); font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
.list { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
.empty { display: grid; gap: 8px; justify-items: start; margin: 0; padding: 18px; color: var(--color-text-muted); font-size: 14px; text-align: left; }
.empty p { margin: 0; }
.empty strong { color: var(--color-text); }
.card { padding: 16px; text-align: left; }
.card--skeleton { min-height: 170px; opacity: .55; }
.card--ready { border-color: var(--color-primary); }
.card__top { display: flex; justify-content: space-between; gap: 10px; }
.card__top strong { color: var(--color-text); font-size: 15px; }
.status { flex-shrink: 0; color: var(--color-primary); font-size: 12px; font-weight: 800; }
.card__meds { margin: 6px 0 0; color: var(--color-text-muted); font-size: 13px; }
.steps { display: flex; margin: 18px 0 12px; padding: 0; list-style: none; }
.steps li { position: relative; display: grid; flex: 1; justify-items: center; gap: 6px; color: var(--color-text-muted); font-size: 12px; font-weight: 700; }
.steps li::before { position: absolute; top: 6px; right: 50%; left: -50%; height: 3px; background: var(--color-border); content: ''; }
.steps li:first-child::before { display: none; }
.steps li.done::before { background: var(--color-primary); }
.steps i { position: relative; z-index: 1; width: 15px; height: 15px; border: 3px solid var(--color-border); border-radius: 50%; background: var(--color-surface); }
.steps li.done { color: var(--color-primary); }
.steps li.done i { border-color: var(--color-primary); background: var(--color-primary); }
.code { display: grid; gap: 3px; margin: 0; padding: 10px 12px; border-radius: 10px; background: var(--color-primary-light); color: var(--color-text); font-size: 13px; }
.code strong { color: var(--color-primary); font-size: 18px; letter-spacing: .08em; }
.code small, .muted { color: var(--color-text-muted); font-size: 12px; }
.card__actions { display: flex; gap: 8px; margin-top: 14px; }
.primary, .secondary { display: grid; flex: 1; min-height: 44px; place-items: center; padding: 0 14px; border-radius: 8px; font: inherit; font-size: 13px; font-weight: 800; text-decoration: none; cursor: pointer; }
.primary { border: 0; background: var(--color-primary); color: #fff; }
.secondary { border: 1px solid var(--color-primary); background: transparent; color: var(--color-primary); }
.empty .primary { flex: none; }
.dose { display: flex; align-items: center; gap: 12px; padding: 12px 14px; text-align: left; }
.dose--done { opacity: .65; }
.dose__time { flex-shrink: 0; min-width: 54px; color: var(--color-primary); font-size: 16px; font-weight: 800; }
.dose__body { display: grid; flex: 1; gap: 3px; min-width: 0; }
.dose__body strong { color: var(--color-text); font-size: 14px; }
.dose__body small { color: var(--color-text-muted); font-size: 12px; }
.dose__check { flex-shrink: 0; min-height: 40px; padding: 0 12px; border: 1px solid var(--color-primary); border-radius: 8px; background: transparent; color: var(--color-primary); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
.dose--done .dose__check { background: var(--color-primary); color: #fff; }
@media (min-width: 900px) { .list { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
