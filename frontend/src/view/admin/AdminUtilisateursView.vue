<script setup>
import { onMounted, ref } from 'vue'
import { useAuthStore } from '../../stores/authStore'
import { getUtilisateur, getUtilisateurs, reactiverUtilisateur, supprimerUtilisateur, suspendreUtilisateur } from '../../services/adminService'
import SuspensionModal from './SuspensionModal.vue'

const auth = useAuthStore()
const ROLES = { client: 'Client', pharmacien: 'Pharmacien', admin: 'Administrateur' }

const role = ref('')
const statut = ref('')
const recherche = ref('')
const page = ref(1)
const liste = ref({ utilisateurs: [], pages: 1, total: 0, compteurs: {} })
const chargement = ref(true)
const erreur = ref('')
const message = ref('')
const enCours = ref(null)
const fiche = ref(null) // compte affiché en détail
const aSuspendre = ref(null)
const motif = ref('')
let minuteur = null

async function charger() {
  chargement.value = true
  try {
    liste.value = await getUtilisateurs({ role: role.value, statut: statut.value, q: recherche.value.trim(), page: page.value })
  } catch (e) { erreur.value = e.message } finally { chargement.value = false }
}
function filtrer() { page.value = 1; charger() }
function chercher() { clearTimeout(minuteur); minuteur = setTimeout(filtrer, 300) }
function allerA(p) { page.value = p; charger() }

async function ouvrirFiche(u) {
  erreur.value = ''
  try { fiche.value = await getUtilisateur(u.id) } catch (e) { erreur.value = e.message }
}

async function executer(u, action, texte) {
  enCours.value = u.id
  erreur.value = ''
  message.value = ''
  try {
    await action()
    message.value = texte
    await charger()
    if (fiche.value?.id === u.id) fiche.value = await getUtilisateur(u.id)
    return true
  } catch (e) { erreur.value = e.message; return false } finally { enCours.value = null }
}
function ouvrirSuspension(u) { aSuspendre.value = u; motif.value = '' }
async function confirmerSuspension() {
  const u = aSuspendre.value
  if (motif.value.trim().length < 3) { erreur.value = 'Indiquez un motif (3 caractères minimum).'; return }
  if (await executer(u, () => suspendreUtilisateur(u.id, motif.value.trim()), `Le compte de ${u.nom} est suspendu et déconnecté.`)) aSuspendre.value = null
}
const reactiver = (u) => executer(u, () => reactiverUtilisateur(u.id), `Le compte de ${u.nom} est réactivé.`)

// ---------- Suppression d'un compte ----------
const aSupprimer = ref(null)
const motifSuppression = ref('')
const confirmationTexte = ref('')
const erreurSuppression = ref('')
const estSuperAdmin = () => (auth.user?.permissions ?? []).includes('*')
// Mêmes règles que le serveur : jamais soi-même ; un admin seulement par un super-admin ;
// un pharmacien seulement avec l'autorisation « Pharmacies »
const peutSupprimer = (u) => !estMoi(u)
  && (u.role !== 'admin' || estSuperAdmin())
  && (u.role !== 'pharmacien' || auth.aPermission('pharmacies'))

function ouvrirSuppression(u) {
  aSupprimer.value = u
  motifSuppression.value = ''
  confirmationTexte.value = ''
  erreurSuppression.value = ''
}
async function confirmerSuppression() {
  const u = aSupprimer.value
  erreurSuppression.value = ''
  if (motifSuppression.value.trim().length < 3) { erreurSuppression.value = 'Indiquez un motif (3 caractères minimum).'; return }
  enCours.value = u.id
  try {
    const rep = await supprimerUtilisateur(u.id, motifSuppression.value.trim(), confirmationTexte.value.trim())
    message.value = rep?.message ?? `Le compte de ${u.nom} a été supprimé.`
    aSupprimer.value = null
    fiche.value = null
    await charger()
  } catch (e) { erreurSuppression.value = e.message } finally { enCours.value = null }
}

const estMoi = (u) => u.id === auth.user?.id
const dateHeure = (iso) => (iso ? new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : 'Jamais')

onMounted(charger)
</script>

<template>
  <section>
    <header class="pro-head">
      <div>
        <h1>Utilisateurs</h1>
        <p>{{ liste.total }} compte(s) · {{ liste.compteurs.client ?? 0 }} clients, {{ liste.compteurs.pharmacien ?? 0 }} pharmaciens, {{ liste.compteurs.admin ?? 0 }} administrateurs</p>
      </div>
    </header>

    <div class="adm-toolbar">
      <input v-model="recherche" class="pro-input" type="search" placeholder="Nom, email ou téléphone" aria-label="Rechercher un compte" @input="chercher" />
      <select v-model="role" class="pro-input select" aria-label="Rôle" @change="filtrer">
        <option value="">Tous les rôles</option>
        <option v-for="(label, cle) in ROLES" :key="cle" :value="cle">{{ label }}</option>
      </select>
      <select v-model="statut" class="pro-input select" aria-label="Statut" @change="filtrer">
        <option value="">Tous les statuts</option>
        <option value="actif">Actifs</option>
        <option value="suspendu">Suspendus</option>
      </select>
    </div>

    <p v-if="message" class="pro-success" role="status">{{ message }}</p>
    <p v-if="erreur && !aSuspendre" class="pro-error" role="alert">{{ erreur }}</p>

    <div class="pro-card adm-scroll">
      <p v-if="chargement && !liste.utilisateurs.length" class="pro-empty">Chargement…</p>
      <p v-else-if="!liste.utilisateurs.length" class="pro-empty">Aucun compte ne correspond.</p>
      <table v-else class="adm-table">
        <thead><tr><th>Compte</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th /></tr></thead>
        <tbody>
          <tr v-for="u in liste.utilisateurs" :key="u.id">
            <td>
              <button type="button" class="lien" @click="ouvrirFiche(u)"><strong>{{ u.nom }}</strong></button>
              <div class="adm-muted">{{ u.email || u.telephone }}</div>
            </td>
            <td>
              {{ ROLES[u.role] ?? u.role }}<span v-if="u.superAdmin" class="adm-muted"> (super)</span>
              <div v-if="u.pharmacie" class="adm-muted">{{ u.pharmacie.nom }}</div>
            </td>
            <td><span class="pro-tag" :class="u.actif ? 'tone-info' : 'tone-danger'">{{ u.actif ? 'Actif' : 'Suspendu' }}</span></td>
            <td class="adm-muted">{{ dateHeure(u.derniereConnexion) }}</td>
            <td>
              <div class="actions">
                <RouterLink v-if="auth.aPermission('roles') && !estMoi(u)" :to="{ name: 'admin-roles', query: { compte: u.id } }" class="pro-btn pro-btn--small pro-btn--ghost">Rôle</RouterLink>
                <template v-if="!estMoi(u)">
                  <button v-if="u.actif" type="button" class="pro-btn pro-btn--small pro-btn--danger" :disabled="enCours === u.id" @click="ouvrirSuspension(u)">Suspendre</button>
                  <button v-else type="button" class="pro-btn pro-btn--small" :disabled="enCours === u.id" @click="reactiver(u)">Réactiver</button>
                  <button v-if="peutSupprimer(u)" type="button" class="pro-btn pro-btn--small pro-btn--danger" :disabled="enCours === u.id" @click="ouvrirSuppression(u)">Supprimer</button>
                </template>
                <span v-else class="adm-muted">Vous</span>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="liste.pages > 1" class="adm-pager" aria-label="Pages">
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page <= 1" @click="allerA(page - 1)">Précédent</button>
      <span class="adm-muted">Page {{ page }} / {{ liste.pages }}</span>
      <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" :disabled="page >= liste.pages" @click="allerA(page + 1)">Suivant</button>
    </nav>

    <!-- Fiche détaillée -->
    <div v-if="fiche" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="fiche-titre" @click.self="fiche = null">
      <div class="pro-modal__box">
        <h2 id="fiche-titre">{{ fiche.nom }}</h2>
        <dl class="infos">
          <dt>Email</dt><dd>{{ fiche.email || '—' }}</dd>
          <dt>Téléphone</dt><dd>{{ fiche.telephone || '—' }}</dd>
          <dt>Rôle</dt><dd>{{ ROLES[fiche.role] }}<template v-if="fiche.pharmacie"> · {{ fiche.pharmacie.nom }}</template></dd>
          <dt>Statut</dt><dd>{{ fiche.actif ? 'Actif' : 'Suspendu — ' + (fiche.motifSuspension || 'sans motif') }}</dd>
          <dt>Inscrit le</dt><dd>{{ dateHeure(fiche.creeLe) }}</dd>
          <dt>Dernière connexion</dt><dd>{{ dateHeure(fiche.derniereConnexion) }}</dd>
          <dt>Sessions ouvertes</dt><dd>{{ fiche.sessionsOuvertes }}</dd>
          <dt>Réservations</dt><dd>{{ fiche.nbReservations }}</dd>
        </dl>
        <h3 class="sous-titre">Dernières activités</h3>
        <ul v-if="fiche.activites.length" class="rows">
          <li v-for="(a, i) in fiche.activites" :key="i"><span>{{ a.description }}</span><small class="adm-muted">{{ dateHeure(a.date) }}</small></li>
        </ul>
        <p v-else class="adm-muted">Aucune activité.</p>
        <div class="pro-modal__actions">
          <button v-if="peutSupprimer(fiche)" type="button" class="pro-btn pro-btn--danger bouton-supprimer" @click="ouvrirSuppression(fiche)">Supprimer le compte</button>
          <button type="button" class="pro-btn pro-btn--ghost" @click="fiche = null">Fermer</button>
        </div>
      </div>
    </div>

    <!-- Confirmation de suppression -->
    <div v-if="aSupprimer" class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="suppr-titre" @click.self="aSupprimer = null">
      <form class="pro-modal__box" @submit.prevent="confirmerSuppression">
        <h2 id="suppr-titre">Supprimer le compte de {{ aSupprimer.nom }} ?</h2>
        <div class="alerte-suppression">
          <strong>Action irréversible.</strong>
          <ul>
            <li>Le compte est supprimé définitivement de la base de données.</li>
            <li>Ses ordonnances, appareils et sessions sont effacés ; il est déconnecté partout.</li>
            <li v-if="aSupprimer.nbReservations">Ses {{ aSupprimer.nbReservations }} réservation(s) sont aussi supprimées, y compris de l’historique des pharmacies.</li>
          </ul>
        </div>
        <label class="champ">Motif (gardé dans le journal d’activité)
          <input v-model="motifSuppression" class="pro-input" type="text" maxlength="255" placeholder="Ex. : demande du client, compte frauduleux…" required />
        </label>
        <label class="champ">Pour confirmer, tapez <strong>SUPPRIMER</strong>
          <input v-model="confirmationTexte" class="pro-input" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" />
        </label>
        <p v-if="erreurSuppression" class="pro-error" role="alert">{{ erreurSuppression }}</p>
        <div class="pro-modal__actions">
          <button type="button" class="pro-btn pro-btn--ghost" :disabled="enCours === aSupprimer.id" @click="aSupprimer = null">Annuler</button>
          <button type="submit" class="pro-btn pro-btn--danger" :disabled="enCours === aSupprimer.id || confirmationTexte.trim() !== 'SUPPRIMER'">
            {{ enCours === aSupprimer.id ? 'Suppression…' : 'Supprimer définitivement' }}
          </button>
        </div>
      </form>
    </div>

    <SuspensionModal
      v-if="aSuspendre"
      v-model="motif"
      :titre="`Suspendre ${aSuspendre.nom}`"
      texte="Le compte est déconnecté de tous ses appareils et ne pourra plus se connecter jusqu’à sa réactivation."
      :erreur="erreur"
      :chargement="enCours === aSuspendre.id"
      @fermer="aSuspendre = null"
      @confirmer="confirmerSuspension"
    />
  </section>
</template>

<style scoped>
.select { flex: 0 1 180px !important; }
.lien { padding: 0; border: 0; background: none; color: var(--color-text); font: inherit; text-align: left; cursor: pointer; }
.lien:hover { color: var(--color-primary); text-decoration: underline; }
.infos { display: grid; grid-template-columns: max-content 1fr; gap: 6px 14px; margin: 0; font-size: 14px; }
.infos dt { color: var(--color-text-muted); font-weight: 700; }
.infos dd { margin: 0; }
.sous-titre { margin: 4px 0 0; font-size: 15px; }
.rows { display: grid; margin: 0; padding: 0; list-style: none; }
.bouton-supprimer { margin-right: auto; }
.alerte-suppression { padding: 12px 14px; border: 1px solid rgb(193 80 62 / 35%); border-radius: 12px; background: rgb(193 80 62 / 8%); color: var(--color-text); font-size: 13px; }
.alerte-suppression strong { color: var(--color-danger); }
.alerte-suppression ul { display: grid; gap: 4px; margin: 6px 0 0; padding-left: 18px; }
.champ { display: grid; gap: 6px; font-size: 13px; font-weight: 700; }
.rows li { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--color-border); font-size: 13px; }
</style>
