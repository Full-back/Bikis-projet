import vue from '@vitejs/plugin-vue'
import { defineConfig, loadEnv } from 'vite'

/**
 * Politique de sécurité du contenu (CSP), ajoutée seulement au build de production :
 * même si un script malveillant était injecté, le navigateur refuserait de l'exécuter
 * ou d'envoyer des données (jeton compris) vers un autre site que l'API BiKiS.
 */
function csp(apiUrl) {
  const api = new URL(apiUrl).origin
  const regles = [
    "default-src 'self'",
    "script-src 'self'",
    // 'unsafe-inline' : nécessaire aux styles dynamiques de Vue (:style)
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
    "font-src 'self' https://fonts.gstatic.com",
    "img-src 'self' data: blob:",
    `connect-src 'self' ${api} https://overpass-api.de`,
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
  ]
  return {
    name: 'bikis-csp',
    apply: 'build',
    transformIndexHtml: () => [
      { tag: 'meta', attrs: { 'http-equiv': 'Content-Security-Policy', content: regles.join('; ') }, injectTo: 'head-prepend' },
    ],
  }
}

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd())
  return {
    plugins: [vue(), csp(env.VITE_API_URL || 'http://127.0.0.1:8000/api')],
  }
})
