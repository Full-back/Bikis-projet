<script setup>
import { onMounted, ref } from 'vue'
import { getPharmacies } from '../../services/adminService'
import { STATUTS_PHARMACIE, usePharmacieActions } from './usePharmacieActions'
import SuspensionModal from './SuspensionModal.vue'

const filtres = [
  { value: '', label: 'Toutes' },
  { value: 'en_attente', label: 'En attente' },
  { value: 'active', label: 'Actives' },
  { value: 'suspendue', label: 'Suspendues' },
]
const statut = ref('')
const recherche = ref('')
const pharmacies = ref([])
const compteurs = ref({})
const chargement = ref(true)
const erreurListe = ref('')
let minuteur = null

async function charger() {
  chargement.value = true
  erreurListe.value = ''
  try {
    const data = await getPharmacies({ statut: statut.value, q: recherche.value.trim() })
    pharmacies.value = data.pharmacies
    compteurs.value = data.compteurs
  } catch (e) { erreurListe.value = e.message } finally { chargement.value = false }
}

const { enCours, erreur, message, fenetre, motif, activer, reactiver, ouvrirSuspension, confirmerSuspension } = usePharmacieActions(charger)

function choisir(v) { statut.value = v; charger() }
function chercher() { clearTimeout(minuteur); minuteur = setTimeout(charger, 300) }
const total = (v) => (v ? compteurs.value[v] ?? 0 : Object.values(compteurs.value).reduce((s, n) => s + Number(n), 0))
const date = (iso) => (iso ? new Date(iso).toLocaleDateString('fr-FR') : '—')

onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Pharmacies</h1>
        <p>Validez les nouvelles inscriptions, suspendez ou réactivez un compte.</p>
      </div>
    </header>

    <div class="adm-toolbar">
      <div class="pro-chips" role="group" aria-label="Filtrer par statut">
        <button v-for="f in filtres" :key="f.value" type="button" :class="{ active: statut === f.value }" :aria-pressed="statut === f.value" @click="choisir(f.value)">{{ f.label }} ({{ total(f.value) }})</button>
      </div>
      <input v-model="recherche" class="pro-input" type="search" placeholder="Nom, quartier ou téléphone" aria-label="Rechercher une pharmacie" @input="chercher" />
    </div>

    <p v-if="message" class="pro-success" role="status">{{ message }}</p>
    <p v-if="erreur && !fenetre" class="pro-error" role="alert">{{ erreur }}</p>
    <p v-if="erreurListe" class="pro-error" role="alert">{{ erreurListe }}</p>

    <div class="pro-card adm-scroll">
      <p v-if="chargement && !pharmacies.length" class="pro-empty">Chargement…</p>
      <p v-else-if="!pharmacies.length" class="pro-empty">Aucune pharmacie pour ce filtre.</p>
      <table v-else class="adm-table">
        <thead>
          <tr><th>Pharmacie</th><th>Statut</th><th>Catalogue</th><th>Réserv. 30 j</th><th>Inscrite le</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
          <tr v-for="p in pharmacies" :key="p.id">
            <td>
              <RouterLink :to="{ name: 'admin-pharmacie-detail', params: { id: p.id } }"><strong>{{ p.nom }}</strong></RouterLink>
              <div class="adm-muted">{{ p.quartier || 'Quartier non renseigné' }} · {{ p.telephone || '—' }}</div>
              <div v-if="p.statut === 'suspendue' && p.motifSuspension" class="adm-muted">Motif : {{ p.motifSuspension }}</div>
            </td>
            <td><span class="pro-tag" :class="STATUTS_PHARMACIE[p.statut]?.tone">{{ STATUTS_PHARMACIE[p.statut]?.label ?? p.statut }}</span></td>
            <td>{{ p.nbStocks }} produit(s)</td>
            <td>{{ p.reservations30j }}</td>
            <td>{{ date(p.creeeLe) }}</td>
            <td>
              <div class="actions">
                <template v-if="p.statut === 'en_attente'">
                  <button type="button" class="pro-btn pro-btn--small" :disabled="enCours === p.id" @click="activer(p)">Activer</button>
                  <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="enCours === p.id" @click="ouvrirSuspension(p)">Refuser</button>
                </template>
                <button v-else-if="p.statut === 'active'" type="button" class="pro-btn pro-btn--small pro-btn--danger" :disabled="enCours === p.id" @click="ouvrirSuspension(p)">Suspendre</button>
                <button v-else type="button" class="pro-btn pro-btn--small" :disabled="enCours === p.id" @click="reactiver(p)">Réactiver</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <SuspensionModal
      v-if="fenetre"
      v-model="motif"
      :titre="fenetre.statut === 'en_attente' ? `Refuser ${fenetre.nom}` : `Suspendre ${fenetre.nom}`"
      :texte="fenetre.statut === 'en_attente' ? 'La pharmacie ne pourra pas se connecter. Vous pourrez la réactiver plus tard.' : 'La pharmacie disparaît des recherches et ses comptes sont déconnectés immédiatement.'"
      :bouton="fenetre.statut === 'en_attente' ? 'Refuser' : 'Suspendre'"
      :erreur="erreur"
      :chargement="enCours === fenetre.id"
      @fermer="fenetre = null"
      @confirmer="confirmerSuspension"
    />
  </section>
</template>

<style scoped>
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
td a { color: var(--color-text); text-decoration: none; }
td a:hover { color: var(--color-primary); text-decoration: underline; }
</style>
