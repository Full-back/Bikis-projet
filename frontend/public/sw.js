// Changer la version vide l'ancien cache chez tous les utilisateurs
const CACHE_NAME = 'bikis-shell-v4'
// Serveur de développement Vite : pas de cache (sinon le code modifié ne se recharge plus)
const DEV = self.location.port === '5173'
const APP_SHELL = ['/', '/manifest.json', '/images/icon-192.png', '/images/icon-512.png', '/images/icon-maskable-512.png', '/images/apple-touch-icon.png', '/images/bikis-logo-192x192.png']

self.addEventListener('install', (event) => {
  if (!DEV) event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)))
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
  if (DEV || request.method !== 'GET' || url.origin !== self.location.origin || url.pathname.startsWith('/api')) return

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

// ---------------- Notifications push ----------------
// Message envoyé par le serveur : { titre, corps, url, tag, icone }
self.addEventListener('push', (event) => {
  let message = {}
  try { message = event.data ? event.data.json() : {} } catch { message = { corps: event.data?.text() } }

  event.waitUntil(self.registration.showNotification(message.titre || 'Bikis', {
    body: message.corps || '',
    icon: message.icone || '/images/bikis-logo-192x192.png',
    badge: '/images/bikis-logo-192x192.png',
    tag: message.tag,            // remplace une notification identique au lieu d'empiler
    renotify: !!message.tag,     // ...mais sonne quand même
    requireInteraction: true,    // reste affichée jusqu'à ce que la pharmacie la voie
    vibrate: [200, 100, 200],
    data: { url: message.url || '/pro' },
  }))
})

// Clic sur la notification : ouvre la réservation (en réutilisant un onglet Bikis déjà ouvert)
self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  const cible = new URL(event.notification.data?.url || '/pro', self.location.origin).href

  event.waitUntil((async () => {
    const onglets = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    const onglet = onglets.find((c) => new URL(c.url).origin === self.location.origin)
    if (onglet) {
      await onglet.focus()
      return onglet.navigate(cible).catch(() => self.clients.openWindow(cible))
    }
    return self.clients.openWindow(cible)
  })())
})
