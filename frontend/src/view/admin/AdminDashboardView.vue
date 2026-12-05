<script setup>
import { computed, onMounted, ref } from 'vue'
import { getStatistiques } from '../../services/adminService'

const periodes = [{ v: 7, l: '7 jours' }, { v: 30, l: '30 jours' }, { v: 90, l: '3 mois' }, { v: 365, l: '1 an' }]
const jours = ref(30)
const stats = ref(null)
const erreur = ref('')
const chargement = ref(true)

const STATUTS_RESA = { attente: 'En attente', acceptee: 'Acceptées', prete: 'Prêtes', recuperee: 'Récupérées', refusee: 'Refusées', annulee: 'Annulées', expiree: 'Expirées' }
const ROLES = { client: 'Clients', pharmacien: 'Pharmaciens', admin: 'Administrateurs' }
const STATUTS_PH = { active: 'Actives', en_attente: 'En attente', suspendue: 'Suspendues' }

const fcfa = (n) => `${Number(n || 0).toLocaleString('fr-FR')} FCFA`
const max = computed(() => Math.max(1, ...(stats.value?.reservations.parJour ?? []).map((j) => j.total)))
// Sur un an, une barre par jour serait illisible : on regroupe par semaine
const barres = computed(() => {
  const serie = stats.value?.reservations.parJour ?? []
  if (serie.length <= 31) return serie
  const groupes = []
  for (let i = 0; i < serie.length; i += 7) {
    const bloc = serie.slice(i, i + 7)
    groupes.push({ jour: bloc[0].jour, total: bloc.reduce((s, j) => s + j.total, 0) })
  }
  return groupes
})
const maxBarres = computed(() => Math.max(1, ...barres.value.map((b) => b.total)))
const dateCourte = (iso) => new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })

async function charger() {
  chargement.value = true
  erreur.value = ''
  try { stats.value = await getStatistiques(jours.value) } catch (e) { erreur.value = e.message } finally { chargement.value = false }
}
function choisir(v) { jours.value = v; charger() }
onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Statistiques</h1>
        <p>Vue d’ensemble de la plateforme Bikis.</p>
      </div>
      <div class="pro-chips" role="group" aria-label="Période">
        <button v-for="p in periodes" :key="p.v" type="button" :class="{ active: jours === p.v }" :aria-pressed="jours === p.v" @click="choisir(p.v)">{{ p.l }}</button>
      </div>
    </header>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
    <div v-if="chargement && !stats" class="adm-kpis"><div v-for="i in 4" :key="i" class="pro-card pro-skeleton" /></div>

    <template v-if="stats">
      <div class="adm-kpis">
        <div class="pro-card adm-kpi"><small>Utilisateurs</small><strong>{{ stats.utilisateurs.total }}</strong><span class="adm-muted">+{{ stats.utilisateurs.nouveaux }} sur la période</span></div>
        <div class="pro-card adm-kpi"><small>Actifs sur la période</small><strong>{{ stats.utilisateurs.actifs }}</strong><span class="adm-muted">{{ stats.utilisateurs.suspendus }} suspendu(s)</span></div>
        <div class="pro-card adm-kpi"><small>Réservations</small><strong>{{ stats.reservations.total }}</strong><span class="adm-muted">{{ stats.reservations.tauxRefus }} % de refus</span></div>
        <div class="pro-card adm-kpi"><small>Montant récupéré</small><strong>{{ fcfa(stats.reservations.montantRecupere) }}</strong><span class="adm-muted">réservations retirées</span></div>
        <div class="pro-card adm-kpi"><small>Pharmacies actives</small><strong>{{ stats.pharmacies.parStatut.active ?? 0 }}</strong><span class="adm-muted">{{ stats.pharmacies.deGarde }} de garde</span></div>
        <div class="pro-card adm-kpi"><small>Ordonnances scannées</small><strong>{{ stats.ordonnancesScannees }}</strong></div>
      </div>

      <div class="pro-card" style="margin-bottom: 16px">
        <h2>Réservations dans le temps</h2>
        <div v-if="stats.reservations.total" class="chart" role="img" :aria-label="`Réservations sur ${jours} jours, maximum ${max} par jour`">
          <div v-for="b in barres" :key="b.jour" class="bar" :title="`${dateCourte(b.jour)} : ${b.total}`">
            <span :style="{ height: `${(b.total / maxBarres) * 100}%` }" />
          </div>
        </div>
        <p v-else class="pro-empty">Aucune réservation sur la période.</p>
        <div v-if="stats.reservations.total" class="chart-axis adm-muted"><span>{{ dateCourte(barres[0].jour) }}</span><span>{{ dateCourte(barres[barres.length - 1].jour) }}</span></div>
      </div>

      <div class="adm-grid adm-grid--2">
        <div class="pro-card">
          <h2>Réservations par statut</h2>
          <ul class="rows">
            <li v-for="(label, cle) in STATUTS_RESA" :key="cle"><span>{{ label }}</span><b>{{ stats.reservations.parStatut[cle] ?? 0 }}</b></li>
          </ul>
        </div>
        <div class="pro-card">
          <h2>Comptes et pharmacies</h2>
          <ul class="rows">
            <li v-for="(label, cle) in ROLES" :key="cle"><span>{{ label }}</span><b>{{ stats.utilisateurs.parRole[cle] ?? 0 }}</b></li>
            <li v-for="(label, cle) in STATUTS_PH" :key="cle"><span>Pharmacies {{ label.toLowerCase() }}</span><b>{{ stats.pharmacies.parStatut[cle] ?? 0 }}</b></li>
          </ul>
        </div>
        <div class="pro-card">
          <h2>Médicaments les plus demandés</h2>
          <ol v-if="stats.medicamentsDemandes.length" class="rows">
            <li v-for="m in stats.medicamentsDemandes" :key="m.nom"><span>{{ m.nom }}</span><b>{{ m.demandes }} demande(s)</b></li>
          </ol>
          <p v-else class="pro-empty">Pas encore de données.</p>
        </div>
        <div class="pro-card">
          <h2>Motifs de refus</h2>
          <ul v-if="stats.refusParMotif.length" class="rows">
            <li v-for="r in stats.refusParMotif" :key="r.motif"><span>{{ r.motif }}</span><b>{{ r.total }}</b></li>
          </ul>
          <p v-else class="pro-empty">Aucun refus sur la période.</p>
        </div>
        <div class="pro-card">
          <h2>Pharmacies les plus sollicitées</h2>
          <ol v-if="stats.pharmaciesLesPlusActives.length" class="rows">
            <li v-for="p in stats.pharmaciesLesPlusActives" :key="p.nom"><span>{{ p.nom }} <small class="adm-muted">{{ p.quartier }}</small></span><b>{{ p.total }}</b></li>
          </ol>
          <p v-else class="pro-empty">Aucune pharmacie active.</p>
        </div>
      </div>
    </template>
  </section>
</template>

<style scoped>
.chart { display: flex; align-items: flex-end; gap: 3px; height: 160px; }
.bar { display: flex; flex: 1; align-items: flex-end; height: 100%; }
.bar span { width: 100%; min-height: 2px; border-radius: 4px 4px 0 0; background: var(--color-primary); }
.chart-axis { display: flex; justify-content: space-between; margin-top: 6px; }
.rows { display: grid; gap: 0; margin: 0; padding: 0; list-style: none; }
.rows li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--color-border); font-size: 14px; }
.rows li:last-child { border-bottom: 0; }
</style>
