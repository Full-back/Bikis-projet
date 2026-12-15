import { computed, ref } from 'vue'

/**
 * Thème de la plateforme : 'clair' | 'sombre' | 'systeme' (suit le réglage du téléphone).
 * Choix mémorisé sur l'appareil (localStorage) et partagé par tous les composants.
 */
const CLE = 'bikis_theme'
const CHOIX = ['clair', 'sombre', 'systeme']
const COULEUR_BARRE = { clair: '#0a2f25', sombre: '#031b14' }

const prefereSombre = window.matchMedia?.('(prefers-color-scheme: dark)')
const choix = ref(CHOIX.includes(localStorage.getItem(CLE)) ? localStorage.getItem(CLE) : 'systeme')
const systemeSombre = ref(!!prefereSombre?.matches)

const themeEffectif = computed(() => (choix.value === 'systeme' ? (systemeSombre.value ? 'sombre' : 'clair') : choix.value))

function appliquer() {
  const sombre = themeEffectif.value === 'sombre'
  document.body.dataset.theme = sombre ? 'dark' : 'light'
  document.documentElement.style.colorScheme = sombre ? 'dark' : 'light'
  document.querySelector('meta[name="theme-color"]')?.setAttribute('content', COULEUR_BARRE[themeEffectif.value])
}

// Le téléphone passe en mode sombre (ex. le soir) : on suit si le choix est « Automatique »
prefereSombre?.addEventListener?.('change', (e) => {
  systemeSombre.value = e.matches
  appliquer()
})

/** À appeler une fois au démarrage (main.js), avant l'affichage */
export function initialiserTheme() {
  appliquer()
}

export function useTheme() {
  function choisir(valeur) {
    if (!CHOIX.includes(valeur)) return
    choix.value = valeur
    localStorage.setItem(CLE, valeur)
    appliquer()
  }
  // Bouton rapide : bascule entre clair et sombre
  function basculer() {
    choisir(themeEffectif.value === 'sombre' ? 'clair' : 'sombre')
  }

  return { choix, themeEffectif, estSombre: computed(() => themeEffectif.value === 'sombre'), choisir, basculer }
}
