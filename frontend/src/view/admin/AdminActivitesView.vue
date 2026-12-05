<script setup>
import { onMounted, ref } from 'vue'
import { getActivites } from '../../services/adminService'

const categorie = ref('')
const recherche = ref('')
const du = ref('')
const au = ref('')
const page = ref(1)
const donnees = ref({ activites: [], pages: 1, total: 0, categories: {} })
const chargement = ref(true)
const erreur = ref('')
const ouverte = ref(null) // id de l'activité dont on affiche les détails
let minuteur = null

const TONS = { connexion: 'tone-muted', inscription: 'tone-info', reservation: 'tone-info', pharmacie: 'tone-warning', utilisateur: 'tone-warning', stock: 'tone-muted', parametres: 'tone-danger' }
const ROLES = { client: 'client', pharmacien: 'pharmacien', admin: 'admin' }

async function charger() {
  chargement.value = true
  erreur.value = ''
  try {
    donnees.value = await getActivites({ categorie: categorie.value, q: recherche.value.trim(), du: du.value, au: au.value, page: page.value })
  } catch (e) { erreur.value = e.message } finally { chargement.value = false }
}
function filtrer() { page.value = 1; charger() }
function chercher() { clearTimeout(minuteur); minuteur = setTimeout(filtrer, 300) }
function choisir(c) { categorie.value = c; filtrer() }
function allerA(p) { page.value = p; charger(); window.scrollTo({ top: 0 }) }
const prefixe = (action) => action.split('.')[0]
const dateHeure = (iso) => new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'medium' })

onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Activités de la plateforme</h1>
        <p>Journal des connexions, réservations et actions d’administration ({{ donnees.total }} évènement(s)).</p>
      </div>
    </header>

    <div class="pro-chips" role="group" aria-label="Catégorie" style="margin-bottom: 12px">
      <button type="button" :class="{ active: !categorie }" :aria-pressed="!categorie" @click="choisir('')">Tout</button>
      <button v-for="(label, cle) in donnees.categories" :key="cle" type="button" :class="{ active: categorie === cle }" :aria-pressed="categorie === cle" @click="choisir(cle)">{{ label }}</button>
    </div>
    <div class="adm-toolbar">
      <input v-model="recherche" class="pro-input" type="search" placeholder="Rechercher dans les descriptions" aria-label="Rechercher" @input="chercher" />
      <label class="date">Du <input v-model="du" class="pro-input" type="date" @change="filtrer" /></label>
      <label class="date">Au <input v-model="au" class="pro-input" type="date" :min="du || undefined" @change="filtrer" /></label>
    </div>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>

    <div class="pro-card">
      <p v-if="chargement && !donnees.activites.length" class="pro-empty">Chargement…</p>
      <p v-else-if="!donnees.activites.length" class="pro-empty">Aucune activité pour ces filtres.</p>
      <ul v-else class="journal">
        <li v-for="a in donnees.activites" :key="a.id">
          <span class="pro-tag" :class="TONS[prefixe(a.action)]">{{ donnees.categories[prefixe(a.action)] ?? prefixe(a.action) }}</span>
          <div class="corps">
            <p>{{ a.description }}</p>
            <small class="adm-muted">
              {{ dateHeure(a.date) }} · {{ a.auteur ? `${a.auteur.nom} (${ROLES[a.auteur.role] ?? a.auteur.role})` : 'Système' }}<template v-if="a.ip"> · {{ a.ip }}</template>
            </small>
            <button v-if="a.details && Object.keys(a.details).length" type="button" class="details-btn" :aria-expanded="ouverte === a.id" @click="ouverte = ouverte === a.id ? null : a.id">{{ ouverte === a.id ? 'Masquer les détails' : 'Détails' }}</button>
            <pre v-if="ouverte === a.id">{{ JSON.stringify(a.details, null, 2) }}</pre>
          </div>
        </li>
      </ul>
    </div>

    <nav v-if="donnees.pages > 1" class="adm-pager" aria-label="Pages">
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page <= 1" @click="allerA(page - 1)">Précédent</button>
      <span class="adm-muted">Page {{ page }} / {{ donnees.pages }}</span>
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page >= donnees.pages" @click="allerA(page + 1)">Suivant</button>
    </nav>
  </section>
</template>

<style scoped>
.date { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; }
.date .pro-input { width: auto; }
.journal { display: grid; margin: 0; padding: 0; list-style: none; }
.journal li { display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--color-border); }
.journal li:last-child { border-bottom: 0; }
.journal .pro-tag { flex-shrink: 0; min-width: 96px; justify-content: center; }
.corps { display: grid; gap: 2px; min-width: 0; }
.corps p { margin: 0; font-size: 14px; }
.details-btn { justify-self: start; padding: 0; border: 0; background: none; color: var(--color-primary); font: inherit; font-size: 12px; font-weight: 800; cursor: pointer; }
pre { overflow-x: auto; margin: 6px 0 0; padding: 10px; border-radius: 8px; background: var(--color-bg); font-size: 12px; }
@media (max-width: 599px) { .journal li { flex-direction: column; gap: 6px; } }
</style>
