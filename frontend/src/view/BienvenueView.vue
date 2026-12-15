<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import ThemeToggle from '../components/common/ThemeToggle.vue'
import { getParametresPublics } from '../services/adminService'
import bikisLogo from '../assets/images/bikis-logo.png'
import pharmacyImage from '../assets/images/image_1.jpg'

/**
 * Page de présentation, commune aux clients et aux pharmacies.
 * C'est la page d'entrée du site ("/") pour les visiteurs non connectés (voir le router).
 */

const router = useRouter()
const support = ref(null)
const ouverte = ref(null) // question de la FAQ ouverte

const etapesClient = [
  { icone: '🔎', titre: 'Cherchez ou scannez', texte: 'Tapez le nom d’un médicament, scannez le code-barres de la boîte ou prenez en photo votre ordonnance.' },
  { icone: '📍', titre: 'Comparez les pharmacies', texte: 'Voyez où il est disponible, à quel prix, à quelle distance, et quelles pharmacies sont ouvertes ou de garde.' },
  { icone: '✅', titre: 'Réservez et récupérez', texte: 'Réservez en un clic. La pharmacie prépare votre commande : présentez votre code au comptoir.' },
]
const etapesPharmacie = [
  { icone: '📝', titre: 'Inscrivez votre officine', texte: 'Remplissez la demande en ligne. L’équipe BiKiS vérifie et active votre compte.' },
  { icone: '📊', titre: 'Importez votre stock', texte: 'Déposez votre fichier Excel : quantités et prix sont mis à jour en une fois, nouveaux produits compris.' },
  { icone: '🔔', titre: 'Recevez des réservations', texte: 'Les clients du quartier vous trouvent. Acceptez, préparez et remettez les commandes depuis votre espace.' },
]
const faq = [
  { q: 'BiKiS est-il gratuit pour les clients ?', r: 'Oui. La recherche, la comparaison et la réservation sont gratuites. Vous payez vos médicaments directement à la pharmacie.' },
  { q: 'Faut-il une ordonnance ?', r: 'Seulement pour les médicaments qui l’exigent : ils sont signalés dans l’application, et la pharmacie vous la demandera au comptoir.' },
  { q: 'Les prix et les stocks sont-ils à jour ?', r: 'Ils sont mis à jour par les pharmacies elles-mêmes. La réservation permet à la pharmacie de confirmer la disponibilité avant votre déplacement.' },
  { q: 'Que deviennent mes données ?', r: 'Votre compte et vos ordonnances ne sont visibles que par vous. Une pharmacie ne voit que les réservations que vous lui adressez.' },
  { q: 'Je suis pharmacien : combien de temps pour être en ligne ?', r: 'Dès que votre demande est validée par l’équipe BiKiS, vous pouvez importer votre stock et apparaître dans les recherches.' },
]

function commencer(nom) {
  router.push({ name: nom })
}

onMounted(async () => {
  try { support.value = (await getParametresPublics())?.telephone_support?.valeur || null } catch { /* facultatif */ }
})
</script>

<template>
  <main class="bv">
    <header class="bv-top">
      <div class="bv-marque">
        <img :src="bikisLogo" alt="" width="36" height="36" />
        <strong>BiKiS</strong>
      </div>
      <div class="bv-top__actions">
        <ThemeToggle />
        <RouterLink :to="{ name: 'login' }" class="bv-lien">Se connecter</RouterLink>
      </div>
    </header>

    <!-- 1. Accroche -->
    <section class="bv-hero">
      <div class="bv-hero__texte">
        <h1>Trouvez vos médicaments dans les pharmacies près de chez vous</h1>
        <p>BiKiS relie les patients et les pharmacies de Brazzaville : disponibilité en temps réel, prix, pharmacies de garde et réservation en ligne.</p>
        <div class="bv-choix">
          <button type="button" class="bv-btn bv-btn--plein" @click="commencer('home')">Je cherche un médicament</button>
          <button type="button" class="bv-btn bv-btn--contour" @click="commencer('pro-inscription')">Je suis une pharmacie</button>
        </div>
      </div>
      <img class="bv-hero__image" :src="pharmacyImage" alt="Comptoir d’une pharmacie" />
    </section>

    <!-- 2. Clients -->
    <section class="bv-section" aria-labelledby="titre-clients">
      <p class="bv-surtitre">Pour les patients</p>
      <h2 id="titre-clients">Votre médicament en 3 étapes</h2>
      <ol class="bv-etapes">
        <li v-for="(e, i) in etapesClient" :key="e.titre">
          <span class="bv-num" aria-hidden="true">{{ e.icone }}</span>
          <h3><small>{{ i + 1 }}.</small> {{ e.titre }}</h3>
          <p>{{ e.texte }}</p>
        </li>
      </ol>
      <button type="button" class="bv-btn bv-btn--plein" @click="commencer('home')">Commencer une recherche</button>
    </section>

    <!-- 3. Pharmacies -->
    <section class="bv-section bv-section--pro" aria-labelledby="titre-pro">
      <p class="bv-surtitre">Pour les pharmacies</p>
      <h2 id="titre-pro">Plus de visibilité, moins de déplacements inutiles</h2>
      <ol class="bv-etapes">
        <li v-for="(e, i) in etapesPharmacie" :key="e.titre">
          <span class="bv-num" aria-hidden="true">{{ e.icone }}</span>
          <h3><small>{{ i + 1 }}.</small> {{ e.titre }}</h3>
          <p>{{ e.texte }}</p>
        </li>
      </ol>
      <div class="bv-choix">
        <button type="button" class="bv-btn bv-btn--plein" @click="commencer('pro-inscription')">Inscrire ma pharmacie</button>
        <RouterLink :to="{ name: 'pro-login' }" class="bv-btn bv-btn--contour">Accéder à mon espace</RouterLink>
      </div>
    </section>

    <!-- 4. Questions fréquentes -->
    <section class="bv-section" aria-labelledby="titre-faq">
      <h2 id="titre-faq">Questions fréquentes</h2>
      <div class="bv-faq">
        <div v-for="(item, i) in faq" :key="item.q" class="bv-faq__item">
          <button type="button" :aria-expanded="ouverte === i" :aria-controls="`faq-${i}`" @click="ouverte = ouverte === i ? null : i">
            <span>{{ item.q }}</span><span aria-hidden="true">{{ ouverte === i ? '−' : '+' }}</span>
          </button>
          <p v-show="ouverte === i" :id="`faq-${i}`">{{ item.r }}</p>
        </div>
      </div>
    </section>

    <!-- 5. Pied de page -->
    <footer class="bv-pied">
      <nav aria-label="Liens utiles">
        <RouterLink :to="{ name: 'home' }">Rechercher un médicament</RouterLink>
        <RouterLink :to="{ name: 'register' }">Créer un compte</RouterLink>
        <RouterLink :to="{ name: 'pro-login' }">Espace pharmacie</RouterLink>
      </nav>
      <p v-if="support">Besoin d’aide ? <a :href="`tel:${support}`">{{ support }}</a></p>
      <p class="bv-copy">© {{ new Date().getFullYear() }} BiKiS · Brazzaville</p>
    </footer>
  </main>
</template>

<style scoped>
.bv { min-height: 100vh; background: var(--color-bg); color: var(--color-text); font-family: var(--font-base); }
.bv-top { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; justify-content: space-between; padding: 12px clamp(16px, 4vw, 48px); background: color-mix(in srgb, var(--color-bg) 90%, transparent); backdrop-filter: blur(8px); }
.bv-marque { display: flex; align-items: center; gap: 10px; color: var(--color-primary); font-size: 20px; }
.bv-top__actions { display: flex; align-items: center; gap: 12px; }
.bv-lien { color: var(--color-primary); font-weight: 800; text-decoration: none; }

.bv-hero { display: grid; gap: 28px; align-items: center; max-width: 1100px; margin: 0 auto; padding: clamp(24px, 6vw, 72px) clamp(16px, 4vw, 48px); }
.bv-hero h1 { margin: 0 0 14px; color: var(--color-primary); font-size: clamp(28px, 5vw, 46px); line-height: 1.1; }
.bv-hero p { margin: 0; color: var(--color-text-muted); font-size: 17px; line-height: 1.55; }
.bv-hero__image { width: 100%; aspect-ratio: 4 / 3; border-radius: 24px; object-fit: cover; box-shadow: 0 20px 48px rgb(31 92 76 / .15); }
@media (min-width: 860px) { .bv-hero { grid-template-columns: 1.1fr 1fr; } }

.bv-choix { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }
.bv-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 22px; border: 2px solid var(--color-primary); border-radius: var(--radius-full); font: inherit; font-weight: 800; text-decoration: none; cursor: pointer; }
.bv-btn--plein { background: var(--color-primary); color: #fff; }
.bv-btn--contour { background: transparent; color: var(--color-primary); }
.bv-btn:focus-visible { outline: 3px solid var(--color-accent); outline-offset: 2px; }

.bv-section { max-width: 1100px; margin: 0 auto; padding: clamp(32px, 6vw, 64px) clamp(16px, 4vw, 48px); }
.bv-section--pro { max-width: none; background: var(--color-primary-light); }
.bv-section--pro > * { max-width: 1004px; margin-right: auto; margin-left: auto; }
.bv-surtitre { margin: 0 0 6px; color: var(--color-accent); font-size: 13px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
.bv-section h2 { margin: 0 0 24px; color: var(--color-primary); font-size: clamp(22px, 3.5vw, 32px); }
.bv-etapes { display: grid; gap: 16px; margin: 0 0 24px; padding: 0; list-style: none; }
@media (min-width: 760px) { .bv-etapes { grid-template-columns: repeat(3, 1fr); } }
.bv-etapes li { padding: 22px; border-radius: var(--radius-md); background: var(--color-surface); box-shadow: 0 6px 20px rgb(31 92 76 / .07); }
.bv-num { display: grid; width: 48px; height: 48px; margin-bottom: 12px; place-items: center; border-radius: 14px; background: var(--color-primary-light); font-size: 24px; }
.bv-section--pro .bv-num { background: var(--color-bg); }
.bv-etapes h3 { margin: 0 0 6px; font-size: 17px; }
.bv-etapes h3 small { color: var(--color-accent); font-size: inherit; }
.bv-etapes p { margin: 0; color: var(--color-text-muted); font-size: 15px; line-height: 1.5; }

.bv-faq { display: grid; gap: 10px; max-width: 760px; }
.bv-faq__item { border-radius: var(--radius-sm); background: var(--color-surface); }
.bv-faq__item button { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 12px; min-height: 52px; padding: 12px 16px; border: 0; background: none; color: var(--color-text); font: inherit; font-weight: 700; text-align: left; cursor: pointer; }
.bv-faq__item button span:last-child { color: var(--color-primary); font-size: 22px; }
.bv-faq__item p { margin: 0; padding: 0 16px 16px; color: var(--color-text-muted); line-height: 1.55; }

.bv-pied { display: grid; gap: 10px; padding: 32px clamp(16px, 4vw, 48px); border-top: 1px solid var(--color-border); text-align: center; }
.bv-pied nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 20px; }
.bv-pied a { color: var(--color-primary); font-weight: 700; text-decoration: none; }
.bv-pied p { margin: 0; color: var(--color-text-muted); font-size: 14px; }
.bv-copy { font-size: 12px !important; }
</style>
