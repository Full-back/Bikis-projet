<script setup>
import { computed, onMounted, ref } from 'vue'
import { getStatistiquesPro } from '../../services/proService'
import { formatFcfa } from '../../utils/formatFcfa'

const periodes = [{ v: 7, l: '7 jours' }, { v: 30, l: '30 jours' }, { v: 90, l: '3 mois' }]
const jours = ref(30)
const stats = ref(null)
const erreur = ref('')
const mesure = ref('demandes') // courbe affichée : demandes ou chiffreAffaires

async function charger() {
  erreur.value = ''
  try { stats.value = await getStatistiquesPro(jours.value) } catch (e) { erreur.value = e.message }
}
function choisir(v) { jours.value = v; charger() }

// Évolution par rapport à la période précédente (+12 %, -5 %...)
function evolution(cle) {
  const a = stats.value?.actuelle[cle]
  const p = stats.value?.precedente[cle]
  if (a == null || p == null || p === 0) return null
  return Math.round(((a - p) / p) * 100)
}

const kpis = computed(() => {
  const a = stats.value?.actuelle
  if (!a) return []
  return [
    { cle: 'chiffreAffaires', label: 'Chiffre d’affaires', valeur: formatFcfa(a.chiffreAffaires), aide: `${a.recuperees} commande(s) retirée(s)` },
    { cle: 'demandes', label: 'Demandes reçues', valeur: a.demandes },
    { cle: 'panierMoyen', label: 'Panier moyen', valeur: formatFcfa(a.panierMoyen) },
    { cle: 'tauxAcceptation', label: 'Taux d’acceptation', valeur: a.tauxAcceptation == null ? '–' : `${a.tauxAcceptation} %`, aide: 'demandes acceptées / répondues' },
    { cle: 'tauxRetrait', label: 'Taux de retrait', valeur: a.tauxRetrait == null ? '–' : `${a.tauxRetrait} %`, aide: 'commandes acceptées venues chercher' },
    { cle: 'delaiReponseMin', label: 'Délai de réponse', valeur: a.delaiReponseMin == null ? '–' : duree(a.delaiReponseMin), aide: 'médiane', inverse: true },
  ]
})

function duree(min) {
  if (min < 60) return `${min} min`
  const h = Math.floor(min / 60)
  return h < 24 ? `${h} h ${String(min % 60).padStart(2, '0')}` : `${Math.round(h / 24)} j`
}

// Courbe : sur 3 mois on regroupe par semaine pour garder des barres lisibles
const barres = computed(() => {
  const serie = stats.value?.parJour ?? []
  if (serie.length <= 31) return serie
  const groupes = []
  for (let i = 0; i < serie.length; i += 7) {
    const bloc = serie.slice(i, i + 7)
    groupes.push({ jour: bloc[0].jour, demandes: bloc.reduce((s, j) => s + j.demandes, 0), chiffreAffaires: bloc.reduce((s, j) => s + j.chiffreAffaires, 0) })
  }
  return groupes
})
const maxBarre = computed(() => Math.max(1, ...barres.value.map((b) => b[mesure.value])))
const maxHeure = computed(() => Math.max(1, ...(stats.value?.parHeure ?? []).map((h) => h.demandes)))
const heuresUtiles = computed(() => (stats.value?.parHeure ?? []).filter((h) => h.heure >= 6 && h.heure <= 23))
const heureDePointe = computed(() => {
  const h = [...(stats.value?.parHeure ?? [])].sort((a, b) => b.demandes - a.demandes)[0]
  return h?.demandes ? `${h.heure} h – ${h.heure + 1} h` : null
})
const dateCourte = (iso) => new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
const libelleBarre = (b) => `${dateCourte(b.jour)} : ${mesure.value === 'demandes' ? `${b.demandes} demande(s)` : formatFcfa(b.chiffreAffaires)}`

onMounted(charger)
</script>

<template>
  <section class="stats-pro">
    <div class="tete">
      <h2>Statistiques</h2>
      <div class="pro-chips" role="group" aria-label="Période">
        <button v-for="p in periodes" :key="p.v" type="button" :class="{ active: jours === p.v }" :aria-pressed="jours === p.v" @click="choisir(p.v)">{{ p.l }}</button>
      </div>
    </div>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
    <div v-else-if="!stats" class="pro-card pro-skeleton" />

    <template v-else>
      <div class="kpis">
        <div v-for="k in kpis" :key="k.cle" class="pro-card kpi">
          <span>{{ k.label }}</span>
          <strong>{{ k.valeur }}</strong>
          <small v-if="evolution(k.cle) !== null" :class="(k.inverse ? -evolution(k.cle) : evolution(k.cle)) >= 0 ? 'hausse' : 'baisse'">
            {{ evolution(k.cle) > 0 ? '▲' : evolution(k.cle) < 0 ? '▼' : '=' }} {{ Math.abs(evolution(k.cle)) }} % vs période précédente
          </small>
          <small v-else-if="k.aide" class="aide">{{ k.aide }}</small>
        </div>
      </div>

      <div class="pro-card bloc">
        <div class="tete">
          <h3>Évolution</h3>
          <div class="pro-chips petit" role="group" aria-label="Mesure affichée">
            <button type="button" :class="{ active: mesure === 'demandes' }" :aria-pressed="mesure === 'demandes'" @click="mesure = 'demandes'">Demandes</button>
            <button type="button" :class="{ active: mesure === 'chiffreAffaires' }" :aria-pressed="mesure === 'chiffreAffaires'" @click="mesure = 'chiffreAffaires'">Chiffre d’affaires</button>
          </div>
        </div>
        <template v-if="stats.actuelle.demandes">
          <div class="chart" role="img" :aria-label="`${mesure === 'demandes' ? 'Demandes' : 'Chiffre d’affaires'} sur ${jours} jours`">
            <div v-for="b in barres" :key="b.jour" class="barre" :title="libelleBarre(b)"><span :style="{ height: `${(b[mesure] / maxBarre) * 100}%` }" /></div>
          </div>
          <div class="axe"><span>{{ dateCourte(barres[0].jour) }}</span><span>Aujourd’hui</span></div>
        </template>
        <p v-else class="pro-empty">Aucune demande sur la période.</p>
      </div>

      <div class="grille">
        <div class="pro-card bloc">
          <h3>Les plus vendus</h3>
          <ol v-if="stats.plusVendus.length" class="lignes">
            <li v-for="m in stats.plusVendus" :key="m.nom"><span>{{ m.nom }} <small>×{{ m.quantite }}</small></span><b>{{ formatFcfa(m.montant) }}</b></li>
          </ol>
          <p v-else class="pro-empty">Pas encore de vente retirée.</p>
        </div>

        <div class="pro-card bloc">
          <h3>Ventes manquées <small class="aide">(refus faute de stock)</small></h3>
          <ol v-if="stats.ventesManquees.length" class="lignes">
            <li v-for="m in stats.ventesManquees" :key="m.nom"><span>{{ m.nom }} <small>{{ m.demandes }} demande(s)</small></span><b class="perdu">{{ formatFcfa(m.montantPerdu) }}</b></li>
          </ol>
          <p v-else class="pro-empty">Aucune vente perdue faute de stock. 👍</p>
          <RouterLink v-if="stats.ventesManquees.length" :to="{ name: 'pro-stocks' }" class="lien">Mettre mes stocks à jour →</RouterLink>
        </div>

        <div class="pro-card bloc">
          <h3>Heures des demandes</h3>
          <p v-if="heureDePointe" class="aide">Heure de pointe : <strong>{{ heureDePointe }}</strong></p>
          <div class="heures" role="img" aria-label="Nombre de demandes selon l’heure de la journée">
            <div v-for="h in heuresUtiles" :key="h.heure" class="heure" :title="`${h.heure} h : ${h.demandes} demande(s)`">
              <span :style="{ height: `${(h.demandes / maxHeure) * 100}%` }" />
              <small v-if="h.heure % 3 === 0">{{ h.heure }}h</small>
            </div>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>

<style scoped>
.stats-pro { display: grid; gap: 12px; margin-top: 20px; }
.tete { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
.tete h2 { margin: 0; font-size: 20px; }
h3 { margin: 0 0 10px; font-size: 16px; }
.bloc .tete h3 { margin: 0; }
.petit button { min-height: 32px; padding: 0 10px; font-size: 12px; }
.kpis { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.kpi { display: grid; gap: 4px; }
.kpi span { color: var(--color-text-muted); font-size: 13px; font-weight: 700; }
.kpi strong { font-size: 22px; }
.kpi small { font-size: 12px; font-weight: 700; }
.hausse { color: var(--color-primary); }
.baisse { color: var(--color-danger); }
.aide { color: var(--color-text-muted); font-size: 12px; font-weight: 500; }
.chart { display: flex; align-items: flex-end; gap: 3px; height: 150px; margin-top: 14px; }
.barre { display: flex; flex: 1; align-items: flex-end; height: 100%; }
.barre span { width: 100%; min-height: 2px; border-radius: 4px 4px 0 0; background: var(--color-primary); }
.axe { display: flex; justify-content: space-between; margin-top: 6px; color: var(--color-text-muted); font-size: 12px; }
.grille { display: grid; gap: 12px; }
.lignes { display: grid; margin: 0; padding: 0; list-style: none; }
.lignes li { display: flex; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--color-border); font-size: 14px; }
.lignes li:last-child { border-bottom: 0; }
.lignes small { color: var(--color-text-muted); }
.perdu { color: var(--color-danger); }
.lien { display: inline-block; margin-top: 8px; color: var(--color-primary); font-size: 13px; font-weight: 800; }
.heures { display: flex; align-items: flex-end; gap: 2px; height: 110px; padding-bottom: 18px; }
.heure { position: relative; display: flex; flex: 1; align-items: flex-end; height: 100%; }
.heure span { width: 100%; min-height: 2px; border-radius: 3px 3px 0 0; background: var(--color-accent); }
.heure small { position: absolute; bottom: -18px; left: 50%; transform: translateX(-50%); color: var(--color-text-muted); font-size: 10px; }
@media (min-width: 900px) {
  .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .grille { grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: start; }
}
</style>
