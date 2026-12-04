// Changer la version vide l'ancien cache chez tous les utilisateurs
const CACHE_NAME = 'bikis-shell-v2'
const APP_SHELL = ['/', '/manifest.json', '/images/bikis-logo-192x192.png', '/images/bikis-logo-512x512.png']

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)))
  self.skipWaiting()
})

self.addEventListener('activate', (event) => {
  // Supprime les anciens caches (dont v1, qui gardait aussi les réponses de l'API)
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))))
      .then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const request = event.request
  const url = new URL(request.url)

  // On ne touche pas : POST, autres domaines (API Laravel) et appels /api.
  // Les stocks et réservations doivent toujours venir du serveur (temps réel).
  if (request.method !== 'GET' || url.origin !== self.location.origin || url.pathname.startsWith('/api')) return

  // Pages : réseau d'abord, page en cache si pas de connexion
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('/')))
    return
  }

  // Fichiers statiques (JS, CSS, images) : cache d'abord, sinon réseau puis mise en cache
  event.respondWith(
    caches.match(request).then((cached) => cached || fetch(request).then((response) => {
      if (response.ok) {
        const copy = response.clone()
        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy))
      }
      return response
    })),
  )
})
