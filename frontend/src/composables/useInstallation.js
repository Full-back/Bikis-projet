import { computed, ref } from 'vue'

/**
 * Installation de Bikis sur l'écran d'accueil.
 * - Android / PC (Chrome, Edge) : le navigateur envoie "beforeinstallprompt", on garde l'évènement
 *   pour afficher sa fenêtre d'installation au clic sur notre bouton.
 * - iPhone / iPad : pas d'installation automatique, on explique "Partager -> Sur l'écran d'accueil".
 * Ce fichier est importé dans main.js pour ne pas rater l'évènement, qui arrive très tôt.
 */
const evenement = ref(null)
const installee = ref(
  window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true,
)
const ignoreeJusqua = ref(Number(localStorage.getItem('bikis_installation_ignoree') || 0))

window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault() // pas la mini-barre automatique : on propose au bon moment
  evenement.value = e
})
window.addEventListener('appinstalled', () => {
  installee.value = true
  evenement.value = null
})

const ua = navigator.userAgent
const estIos = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
// Sur iPhone, seul Safari sait ajouter à l'écran d'accueil (Chrome iOS depuis iOS 16.4 aussi, via Partager)
const estIosSafari = estIos && !/crios|fxios|edgios/i.test(ua)

export function useInstallation() {
  const mode = computed(() => {
    if (installee.value) return 'installee'
    if (evenement.value) return 'bouton'
    if (estIos) return 'ios'
    return 'indisponible'
  })
  const aProposer = computed(() => (mode.value === 'bouton' || mode.value === 'ios') && Date.now() > ignoreeJusqua.value)

  async function installer() {
    if (!evenement.value) return false
    evenement.value.prompt()
    const { outcome } = await evenement.value.userChoice
    evenement.value = null // utilisable une seule fois
    if (outcome === 'accepted') installee.value = true
    return outcome === 'accepted'
  }

  // "Plus tard" : on ne redemande pas avant 14 jours
  function ignorer() {
    ignoreeJusqua.value = Date.now() + 14 * 24 * 3600 * 1000
    localStorage.setItem('bikis_installation_ignoree', String(ignoreeJusqua.value))
  }

  return { mode, aProposer, estIosSafari, installer, ignorer }
}
