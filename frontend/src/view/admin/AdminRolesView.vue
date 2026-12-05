<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import { changerRole, getPharmacies, getRoles, getUtilisateur, getUtilisateurs } from '../../services/adminService'

const route = useRoute()
const auth = useAuthStore()
const jeSuisSuper = computed(() => !!auth.user?.permissions?.includes('*'))

const donnees = ref(null) // { roles, permissions, admins }
const erreur = ref('')
const message = ref('')

// Compte en cours de modification
const compte = ref(null)
const form = ref({ role: 'client', pharmacieId: null, permissions: [], superAdmin: false })
const pharmacies = ref([])
const enregistrement = ref(false)

// Recherche d'un compte (nécessite aussi l'autorisation "utilisateurs")
const recherche = ref('')
const resultats = ref([])
let minuteur = null

async function charger() {
  try { donnees.value = await getRoles() } catch (e) { erreur.value = e.message }
}

function editer(u) {
  compte.value = u
  message.value = ''
  erreur.value = ''
  form.value = {
    role: u.role,
    pharmacieId: u.pharmacie?.id ?? null,
    permissions: (u.permissions ?? []).filter((p) => p !== '*'),
    superAdmin: !!u.superAdmin,
  }
  resultats.value = []
  recherche.value = ''
}

function chercher() {
  clearTimeout(minuteur)
  if (recherche.value.trim().length < 2) { resultats.value = []; return }
  minuteur = setTimeout(async () => {
    try { resultats.value = (await getUtilisateurs({ q: recherche.value.trim() })).utilisateurs.filter((u) => u.id !== auth.user?.id).slice(0, 8) } catch (e) { erreur.value = e.message }
  }, 300)
}

async function enregistrer() {
  erreur.value = ''
  const f = form.value
  if (f.role === 'pharmacien' && !f.pharmacieId) { erreur.value = 'Choisissez la pharmacie de ce compte.'; return }
  enregistrement.value = true
  try {
    const u = await changerRole(compte.value.id, {
      role: f.role,
      pharmacieId: f.role === 'pharmacien' ? f.pharmacieId : null,
      permissions: f.role === 'admin' ? (f.superAdmin ? ['*'] : f.permissions) : [],
    })
    message.value = `${u.nom} est maintenant ${donnees.value.roles.find((r) => r.cle === u.role)?.label.toLowerCase()}.` + (u.role !== compte.value.role ? ' Ce compte devra se reconnecter.' : '')
    compte.value = null
    await charger()
  } catch (e) { erreur.value = e.message } finally { enregistrement.value = false }
}

onMounted(async () => {
  await charger()
  // La liste des pharmacies n'est proposée que si l'administrateur peut la consulter
  if (auth.aPermission('pharmacies')) {
    try { pharmacies.value = (await getPharmacies({ statut: 'active' })).pharmacies } catch { /* saisie manuelle */ }
  }
  // Arrivée depuis la page Utilisateurs (bouton "Rôle")
  if (route.query.compte && auth.aPermission('utilisateurs')) {
    try { editer(await getUtilisateur(route.query.compte)) } catch (e) { erreur.value = e.message }
  }
})
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Rôles et autorisations</h1>
        <p>Chaque compte a un rôle. Les administrateurs n’accèdent qu’aux pages cochées.</p>
      </div>
    </header>

    <p v-if="message" class="pro-success" role="status">{{ message }}</p>
    <p v-if="erreur && !compte" class="pro-error" role="alert">{{ erreur }}</p>
    <div v-if="!donnees" class="pro-card pro-skeleton" />

    <template v-else>
      <div class="adm-kpis">
        <div v-for="r in donnees.roles" :key="r.cle" class="pro-card adm-kpi">
          <small>{{ r.label }}</small><strong>{{ r.total }}</strong><span class="adm-muted">{{ r.description }}</span>
        </div>
      </div>

      <div class="adm-grid adm-grid--2">
        <div class="pro-card">
          <h2>Administrateurs</h2>
          <ul class="rows">
            <li v-for="a in donnees.admins" :key="a.id">
              <span>
                <strong>{{ a.nom }}</strong> <span v-if="!a.actif" class="pro-tag tone-danger">Suspendu</span><br />
                <small class="adm-muted">{{ a.superAdmin ? 'Toutes les autorisations' : (a.permissions.length ? a.permissions.map((p) => donnees.permissions.find((x) => x.cle === p)?.label ?? p).join(', ') : 'Aucune autorisation') }}</small>
              </span>
              <span v-if="a.id === auth.user?.id" class="adm-muted">Vous</span>
              <button v-else-if="!a.superAdmin || jeSuisSuper" type="button" class="pro-btn pro-btn--small pro-btn--ghost" @click="editer(a)">Modifier</button>
            </li>
          </ul>
        </div>

        <div class="pro-card">
          <h2>Changer le rôle d’un compte</h2>
          <template v-if="auth.aPermission('utilisateurs')">
            <input v-model="recherche" class="pro-input" type="search" placeholder="Nom, email ou téléphone" aria-label="Rechercher un compte" @input="chercher" />
            <ul v-if="resultats.length" class="rows">
              <li v-for="u in resultats" :key="u.id">
                <span>{{ u.nom }} <small class="adm-muted">{{ u.email }} · {{ u.role }}</small></span>
                <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" @click="editer(u)">Choisir</button>
              </li>
            </ul>
          </template>
          <p v-else class="adm-muted">L’autorisation « Utilisateurs » est nécessaire pour rechercher un compte. Vous pouvez modifier les administrateurs ci-contre.</p>

          <h3 class="sous-titre">Autorisations disponibles</h3>
          <ul class="rows">
            <li v-for="p in donnees.permissions" :key="p.cle"><span>{{ p.label }}</span></li>
          </ul>
        </div>
      </div>
    </template>

    <!-- Fenêtre de modification -->
    <div v-if="compte" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="role-titre" @click.self="compte = null">
      <form class="pro-modal__box" @submit.prevent="enregistrer">
        <h2 id="role-titre">Rôle de {{ compte.nom }}</h2>
        <p class="adm-muted">{{ compte.email }}</p>
        <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>

        <fieldset class="groupe">
          <legend class="pro-label">Rôle</legend>
          <label v-for="r in donnees.roles" :key="r.cle" class="adm-check">
            <input v-model="form.role" type="radio" name="role" :value="r.cle" /> <span><strong>{{ r.label }}</strong> — <small class="adm-muted">{{ r.description }}</small></span>
          </label>
        </fieldset>

        <label v-if="form.role === 'pharmacien'" class="pro-label">Pharmacie
          <select v-if="pharmacies.length" v-model.number="form.pharmacieId" class="pro-input">
            <option :value="null" disabled>Choisir…</option>
            <option v-for="p in pharmacies" :key="p.id" :value="p.id">{{ p.nom }} ({{ p.quartier }})</option>
          </select>
          <input v-else v-model.number="form.pharmacieId" class="pro-input" type="number" min="1" placeholder="Numéro de la pharmacie" />
        </label>

        <fieldset v-if="form.role === 'admin'" class="groupe">
          <legend class="pro-label">Autorisations</legend>
          <label v-if="jeSuisSuper" class="adm-check"><input v-model="form.superAdmin" type="checkbox" /> <strong>Super-administrateur (tout)</strong></label>
          <label v-for="p in donnees.permissions" :key="p.cle" class="adm-check">
            <input v-model="form.permissions" type="checkbox" :value="p.cle" :disabled="form.superAdmin" /> {{ p.label }}
          </label>
        </fieldset>

        <p v-if="form.role !== compte.role" class="adm-muted">Le changement de rôle déconnecte ce compte de tous ses appareils.</p>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" @click="compte = null">Annuler</button>
          <button type="submit" class="pro-btn" :disabled="enregistrement">{{ enregistrement ? 'Enregistrement…' : 'Enregistrer' }}</button>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.rows { display: grid; margin: 10px 0 0; padding: 0; list-style: none; }
.rows li { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--color-border); font-size: 14px; }
.rows li:last-child { border-bottom: 0; }
.sous-titre { margin: 18px 0 0; font-size: 15px; }
.groupe { display: grid; gap: 2px; margin: 0; padding: 0; border: 0; }
.groupe legend { margin-bottom: 6px; }
</style>
