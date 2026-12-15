import './assets/tokens.css'
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router/index.js'
import { useAuthStore } from './stores/authStore'
import './style.css'
import './assets/css/client.css' // style commun des pages client (après style.css pour primer)
import './composables/useInstallation' // écoute « installer l'application » dès le démarrage
import { initialiserTheme } from './composables/useTheme'

initialiserTheme() // mode clair / sombre appliqué avant l'affichage (pas de flash blanc)

const app = createApp(App)
const pinia = createPinia()
app.use(pinia)
app.use(router)

const auth = useAuthStore(pinia)
auth.fetchMe().finally(() => app.mount('#app'))

// Service worker : hors ligne + réception des notifications push
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}))
}
