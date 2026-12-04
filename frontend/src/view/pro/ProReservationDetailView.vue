<script setup>
import { computed, inject, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  accepterReservation,
  getReservationPro,
  marquerPrete,
  marquerRecuperee,
  refuserReservation,
  statutsPro,
} from '../../services/proService'
import { formatFcfa } from '../../utils/formatFcfa'

const route = useRoute()
const router = useRouter()
const { rafraichirCompteur } = inject('pro')

const demande = ref(null)
const etat = ref('loading')
const erreur = ref('')
const message = ref('')
const occupe = ref(false)

// Refus
const fenetreRefus = ref(false)
const motif = ref('')
const details = ref('')
// Retrait
const code = ref('')

const toutDisponible = computed(() => demande.value?.medicaments.every((m) => m.disponible))

async function charger() {
  etat.value = 'loading'
  erreur.value = ''
  try {
    demande.value = await getReservationPro(route.params.id)
    etat.value = 'ready'
  } catch (e) {
    erreur.value = e.message
    etat.value = 'error'
  }
}

// Lance une action puis recharge le détail (stocks et historique à jour)
async function agir(action, succes) {
  erreur.value = ''
  message.value = ''
  occupe.value = true
  try {
    await action()
    await charger()
    message.value = succes
    rafraichirCompteur()
  } catch (e) {
    erreur.value = e.message
  } finally {
    occupe.value = false
  }
}

const accepter = () => agir(() => accepterReservation(demande.value.id), 'Demande acceptée. Préparez la commande puis marquez-la « prête ».')
const prete = () => agir(() => marquerPrete(demande.value.id), 'Commande prête : le client est prévenu et a 24 h pour venir.')

function refuser() {
  if (!motif.value) { erreur.value = 'Choisissez un motif de refus.'; return }
  fenetreRefus.value = false
  agir(() => refuserReservation(demande.value.id, motif.value, details.value), 'Demande refusée. Le client voit le motif.')
}

function valider() {
  if (code.value.trim().length < 4) { erreur.value = 'Saisissez le code de retrait donné par le client.'; return }
  agir(() => marquerRecuperee(demande.value.id, code.value.trim()), 'Retrait validé. Le stock a été mis à jour.')
    .then(() => { if (!erreur.value) code.value = '' })
}

function quand(iso) {
  return new Date(iso).toLocaleString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}

watch(() => route.params.id, charger)
onMounted(charger)
</script>

<template>
  <section>
    <button type="button" class="back" @click="router.push({ name: 'pro-reservations' })">‹ Demandes</button>

    <div v-if="etat === 'loading'" class="pro-card pro-skeleton" aria-busy="true"></div>

    <div v-else-if="etat === 'error'" class="pro-card">
      <p class="pro-error" role="alert">{{ erreur }}</p>
      <button type="button" class="pro-btn" @click="charger">Réessayer</button>
    </div>

    <template v-else>
      <header class="pro-head">
        <div>
          <h1>Demande N° {{ demande.id }}</h1>
          <p>Reçue {{ quand(demande.creeLe) }}</p>
        </div>
        <span class="pro-tag" :class="`tone-${statutsPro[demande.statut]?.tone}`">{{ statutsPro[demande.statut]?.label }}</span>
      </header>

      <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
      <p v-if="message" class="pro-success" role="status">{{ message }}</p>

      <div class="layout">
        <div class="col">
          <!-- Médicaments demandés + stock actuel -->
          <section class="pro-card">
            <h2>Médicaments demandés</h2>
            <table class="lignes">
              <thead><tr><th>Médicament</th><th>Qté</th><th>En stock</th><th>Prix</th></tr></thead>
              <tbody>
                <tr v-for="m in demande.medicaments" :key="m.nom" :class="{ manque: demande.statut === 'attente' && !m.disponible }">
                  <td><strong>{{ m.nom }}</strong><small>{{ m.dosage }}</small></td>
                  <td>{{ m.quantite }}</td>
                  <td>
                    {{ m.stockActuel }}
                    <span v-if="demande.statut === 'attente' && !m.disponible" class="pro-tag tone-danger">insuffisant</span>
                  </td>
                  <td>{{ formatFcfa(m.prixUnitaire * m.quantite) }}</td>
                </tr>
              </tbody>
              <tfoot><tr><td colspan="3">Total</td><td>{{ formatFcfa(demande.total) }}</td></tr></tfoot>
            </table>
          </section>

          <!-- Ordonnance transmise (liste des médicaments lus, sans photo) -->
          <section v-if="demande.ordonnance" class="pro-card">
            <h2>📄 Ordonnance transmise</h2>
            <p class="muted">
              Scannée le {{ new Date(demande.ordonnance.creeLe).toLocaleDateString('fr-FR') }}<template v-if="demande.ordonnance.medecin"> · {{ demande.ordonnance.medecin }}</template>
            </p>
            <ul class="ordo">
              <li v-for="(m, i) in demande.ordonnance.medicaments" :key="i">
                <strong>{{ m.nom }}</strong> {{ m.dosage }} <span v-if="m.quantite">× {{ m.quantite }}</span>
                <small v-if="m.posologie">{{ m.posologie }}</small>
              </li>
            </ul>
            <p class="muted">Lecture automatique : vérifiez l’ordonnance originale au moment du retrait.</p>
          </section>
          <p v-else class="muted no-ordo">Pas d’ordonnance jointe à cette demande.</p>
        </div>

        <div class="col">
          <!-- Client -->
          <section class="pro-card">
            <h2>Client</h2>
            <p class="client">{{ demande.client.nom ?? 'Client Bikis' }}</p>
            <a v-if="demande.client.telephone" class="pro-btn pro-btn--ghost pro-btn--small" :href="`tel:${demande.client.telephone}`">Appeler {{ demande.client.telephone }}</a>
          </section>

          <!-- Actions selon l'étape -->
          <section class="pro-card actions">
            <h2>Traitement</h2>

            <template v-if="demande.statut === 'attente'">
              <p v-if="!toutDisponible" class="muted">Stock insuffisant pour au moins un médicament : refusez, ou mettez le stock à jour avant d’accepter.</p>
              <button type="button" class="pro-btn" :disabled="occupe || !toutDisponible" @click="accepter">Accepter la demande</button>
              <button type="button" class="pro-btn pro-btn--ghost" :disabled="occupe" @click="fenetreRefus = true; motif = toutDisponible ? '' : 'Produit en rupture'">Refuser…</button>
            </template>

            <template v-else-if="demande.statut === 'acceptee'">
              <p class="muted">Préparez les médicaments, puis prévenez le client.</p>
              <button type="button" class="pro-btn" :disabled="occupe" @click="prete">Commande prête</button>
            </template>

            <template v-else-if="demande.statut === 'prete'">
              <p class="muted">À récupérer avant {{ quand(demande.delaiRetrait) }}. Demandez le code au client.</p>
              <form class="code-form" @submit.prevent="valider">
                <input v-model="code" class="pro-input code-input" type="text" maxlength="12" placeholder="Code de retrait" autocomplete="off" autocapitalize="characters" aria-label="Code de retrait" />
                <button type="submit" class="pro-btn" :disabled="occupe">Valider le retrait</button>
              </form>
            </template>

            <p v-else class="muted">
              Demande terminée.<template v-if="demande.motifRefus"> Motif : <strong>{{ demande.motifRefus }}</strong></template>
            </p>
          </section>

          <!-- Historique -->
          <section class="pro-card">
            <h2>Historique</h2>
            <ol class="histo">
              <li v-for="(e, i) in demande.historique" :key="i"><span>{{ statutsPro[e.statut]?.label ?? e.statut }}</span><small>{{ quand(e.date) }}</small></li>
            </ol>
          </section>
        </div>
      </div>
    </template>

    <!-- Fenêtre de refus -->
    <div v-if="fenetreRefus" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="refus-titre" @click.self="fenetreRefus = false">
      <form class="pro-modal__box" @submit.prevent="refuser">
        <h2 id="refus-titre">Refuser la demande</h2>
        <p class="muted">Le client verra ce motif et pourra chercher une autre pharmacie.</p>
        <label v-for="m in demande.motifsRefus" :key="m" class="motif"><input v-model="motif" type="radio" name="motif" :value="m" /> {{ m }}</label>
        <label v-if="motif === 'Autre'" class="pro-label">Précisez
          <input v-model="details" class="pro-input" type="text" maxlength="200" />
        </label>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" @click="fenetreRefus = false">Annuler</button>
          <button type="submit" class="pro-btn pro-btn--danger">Refuser</button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.back { min-height: 40px; margin-bottom: 8px; padding: 0; border: 0; background: none; color: var(--color-primary); font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
.layout { display: grid; gap: 16px; }
.col { display: grid; gap: 16px; align-content: start; }
.muted { margin: 0 0 10px; color: var(--color-text-muted); font-size: 13px; }
.no-ordo { padding: 0 4px; }
.lignes { width: 100%; border-collapse: collapse; font-size: 14px; }
.lignes th { padding: 6px 4px; color: var(--color-text-muted); font-size: 12px; text-align: left; }
.lignes td { padding: 10px 4px; border-top: 1px solid var(--color-border); vertical-align: top; }
.lignes td small { display: block; color: var(--color-text-muted); font-size: 12px; }
.lignes tr.manque td { background: color-mix(in srgb, var(--color-danger) 7%, transparent); }
.lignes tfoot td { font-weight: 800; }
.ordo { display: grid; gap: 8px; margin: 0 0 10px; padding-left: 18px; font-size: 14px; }
.ordo small { display: block; color: var(--color-text-muted); }
.client { margin: 0 0 10px; font-size: 15px; font-weight: 800; }
.actions { display: grid; gap: 10px; }
.code-form { display: grid; gap: 8px; }
.code-input { font-size: 20px; font-weight: 800; letter-spacing: .15em; text-align: center; text-transform: uppercase; }
.histo { display: grid; gap: 8px; margin: 0; padding-left: 18px; font-size: 14px; }
.histo li span { font-weight: 700; }
.histo small { display: block; color: var(--color-text-muted); font-size: 12px; }
.motif { display: flex; align-items: center; gap: 10px; min-height: 40px; font-size: 15px; }
.motif input { width: 18px; height: 18px; accent-color: var(--color-primary); }
@media (min-width: 1000px) { .layout { grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); } }
</style>
