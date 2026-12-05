<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { getPharmacie } from '../../services/adminService'
import { STATUTS_PHARMACIE, usePharmacieActions } from './usePharmacieActions'
import SuspensionModal from './SuspensionModal.vue'

const route = useRoute()
const pharmacie = ref(null)
const erreurChargement = ref('')

const STATUTS_RESA = { attente: 'En attente', acceptee: 'Acceptées', prete: 'Prêtes', recuperee: 'Récupérées', refusee: 'Refusées', annulee: 'Annulées', expiree: 'Expirées' }
const STOCKS = { ok: 'En stock', limite: 'Stock bas', rupture: 'Rupture' }

async function charger() {
  try { pharmacie.value = await getPharmacie(route.params.id) } catch (e) { erreurChargement.value = e.message }
}
const { enCours, erreur, message, fenetre, motif, activer, reactiver, ouvrirSuspension, confirmerSuspension } = usePharmacieActions(charger)
const dateHeure = (iso) => (iso ? new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : 'Jamais')

onMounted(charger)
</script>

<template>
  <section>
    <RouterLink :to="{ name: 'admin-pharmacies' }" class="back">← Pharmacies</RouterLink>
    <p v-if="erreurChargement" class="pro-error" role="alert">{{ erreurChargement }}</p>
    <div v-else-if="!pharmacie" class="pro-card pro-skeleton" />

    <template v-else>
      <header class="pro-head">
        <div>
          <h1>{{ pharmacie.nom }}</h1>
          <p>{{ pharmacie.quartier }} · {{ pharmacie.telephone }} <span class="pro-tag" :class="STATUTS_PHARMACIE[pharmacie.statut]?.tone">{{ STATUTS_PHARMACIE[pharmacie.statut]?.label }}</span></p>
        </div>
        <div class="actions">
          <template v-if="pharmacie.statut === 'en_attente'">
            <button type="button" class="pro-btn" :disabled="enCours" @click="activer(pharmacie)">Activer la pharmacie</button>
            <button type="button" class="pro-btn pro-btn--ghost" :disabled="enCours" @click="ouvrirSuspension(pharmacie)">Refuser</button>
          </template>
          <button v-else-if="pharmacie.statut === 'active'" type="button" class="pro-btn pro-btn--danger" :disabled="enCours" @click="ouvrirSuspension(pharmacie)">Suspendre</button>
          <button v-else type="button" class="pro-btn" :disabled="enCours" @click="reactiver(pharmacie)">Réactiver</button>
        </div>
      </header>

      <p v-if="message" class="pro-success" role="status">{{ message }}</p>
      <p v-if="erreur && !fenetre" class="pro-error" role="alert">{{ erreur }}</p>
      <p v-if="pharmacie.statut === 'suspendue'" class="pro-error">Motif de suspension : {{ pharmacie.motifSuspension || 'non précisé' }}</p>

      <div class="adm-grid adm-grid--2">
        <div class="pro-card">
          <h2>Informations</h2>
          <dl class="infos">
            <dt>Adresse</dt><dd>{{ pharmacie.adresse || '—' }}</dd>
            <dt>Repère</dt><dd>{{ pharmacie.repere || '—' }}</dd>
            <dt>Horaires</dt><dd>{{ pharmacie.horaires || '—' }}</dd>
            <dt>Position GPS</dt><dd>{{ pharmacie.position ? pharmacie.position.join(', ') : 'Non renseignée' }}</dd>
            <dt>De garde</dt><dd>{{ pharmacie.estDeGarde ? 'Oui' : 'Non' }}</dd>
            <dt>Inscrite le</dt><dd>{{ dateHeure(pharmacie.creeeLe) }}</dd>
            <dt>Validée le</dt><dd>{{ pharmacie.valideeLe ? dateHeure(pharmacie.valideeLe) : 'Pas encore' }}</dd>
          </dl>
        </div>

        <div class="pro-card">
          <h2>Comptes pharmaciens</h2>
          <ul class="rows">
            <li v-for="c in pharmacie.comptes" :key="c.id">
              <span><strong>{{ c.nom }}</strong><br /><small class="adm-muted">{{ c.email }}</small></span>
              <small class="adm-muted">{{ c.actif ? 'Dernière connexion : ' + dateHeure(c.derniereConnexion) : 'Compte suspendu' }}</small>
            </li>
          </ul>
          <p v-if="!pharmacie.comptes.length" class="pro-empty">Aucun compte rattaché.</p>
        </div>

        <div class="pro-card">
          <h2>Catalogue ({{ pharmacie.nbStocks }} produits)</h2>
          <ul class="rows">
            <li v-for="(label, cle) in STOCKS" :key="cle"><span>{{ label }}</span><b>{{ pharmacie.stocksParStatut[cle] ?? 0 }}</b></li>
          </ul>
        </div>

        <div class="pro-card">
          <h2>Réservations (toutes)</h2>
          <ul class="rows">
            <li v-for="(label, cle) in STATUTS_RESA" :key="cle"><span>{{ label }}</span><b>{{ pharmacie.reservationsParStatut[cle] ?? 0 }}</b></li>
          </ul>
        </div>
      </div>

      <div class="pro-card" style="margin-top: 16px">
        <h2>Historique</h2>
        <ul v-if="pharmacie.activites.length" class="rows">
          <li v-for="(a, i) in pharmacie.activites" :key="i">
            <span>{{ a.description }}<small v-if="a.details?.motif" class="adm-muted"> — {{ a.details.motif }}</small></span>
            <small class="adm-muted">{{ dateHeure(a.date) }}</small>
          </li>
        </ul>
        <p v-else class="pro-empty">Aucune activité enregistrée.</p>
      </div>
    </template>

    <SuspensionModal
      v-if="fenetre"
      v-model="motif"
      :titre="fenetre.statut === 'en_attente' ? 'Refuser l’inscription' : 'Suspendre la pharmacie'"
      :bouton="fenetre.statut === 'en_attente' ? 'Refuser' : 'Suspendre'"
      :erreur="erreur"
      :chargement="!!enCours"
      @fermer="fenetre = null"
      @confirmer="confirmerSuspension"
    />
  </section>
</template>

<style scoped>
.back { display: inline-block; margin-bottom: 12px; color: var(--color-primary); font-size: 14px; font-weight: 800; text-decoration: none; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; }
.pro-head .pro-tag { margin-left: 6px; }
.infos { display: grid; grid-template-columns: max-content 1fr; gap: 8px 16px; margin: 0; font-size: 14px; }
.infos dt { color: var(--color-text-muted); font-weight: 700; }
.infos dd { margin: 0; }
.rows { display: grid; margin: 0; padding: 0; list-style: none; }
.rows li { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--color-border); font-size: 14px; }
.rows li:last-child { border-bottom: 0; }
</style>
