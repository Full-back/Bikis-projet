import { computed, ref } from 'vue'
import api from '../services/api'

/**
 * Notifications push de l'espace pharmacie (une instance partagée par toute l'app).
 * etat : 'chargement' | 'non-supporte' | 'indisponible' (serveur sans clés) | 'refuse' | 'inactif' | 'actif'
 */
const etat = ref('chargement')
const occupe = ref(false)
const erreur = ref('')
let clePublique = null

const supporte = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window

// La clé VAPID (base64 URL) doit être convertie en octets pour le navigateur
function enOctets(base64) {
  const brut = atob((base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/'))
  return Uint8Array.from(brut, (c) => c.charCodeAt(0))
}

async function abonnementActuel() {
  const enregistrement = await navigator.serviceWorker.ready
  return enregistrement.pushManager.getSubscription()
}

async function verifier() {
  erreur.value = ''
  if (!supporte()) { etat.value = 'non-supporte'; return }
  try {
    const abonnement = await abonnementActuel()
    const { data } = await api.get('/pro/push', { params: abonnement ? { endpoint: abonnement.endpoint } : {} })
    clePublique = data.clePublique
    if (!data.disponible) etat.value = 'indisponible'
    else if (Notification.permission === 'denied') etat.value = 'refuse'
    else if (abonnement && data.abonne) etat.value = 'actif'
    else if (abonnement && Notification.permission === 'granted') {
      // Abonné côté navigateur mais inconnu du serveur (autre compte, base vidée) : on le renvoie
      await api.post('/pro/push', abonnement.toJSON())
      etat.value = 'actif'
    } else etat.value = 'inactif'
  } catch {
    etat.value = 'inactif'
  }
}

async function activer() {
  erreur.value = ''
  occupe.value = true
  try {
    const permission = await Notification.requestPermission()
    if (permission !== 'granted') { etat.value = permission === 'denied' ? 'refuse' : 'inactif'; return }
    const enregistrement = await navigator.serviceWorker.ready
    let abonnement = await enregistrement.pushManager.getSubscription()
    if (!abonnement) {
      abonnement = await enregistrement.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: enOctets(clePublique) })
    }
    await api.post('/pro/push', abonnement.toJSON())
    etat.value = 'actif'
  } catch (e) {
    erreur.value = e.response?.data?.message || 'Impossible d’activer les notifications sur cet appareil.'
  } finally {
    occupe.value = false
  }
}

async function desactiver() {
  erreur.value = ''
  occupe.value = true
  try {
    const abonnement = await abonnementActuel()
    if (abonnement) {
      await api.delete('/pro/push', { data: { endpoint: abonnement.endpoint } }).catch(() => {})
      await abonnement.unsubscribe()
    }
    etat.value = 'inactif'
  } finally {
    occupe.value = false
  }
}

async function tester() {
  erreur.value = ''
  try {
    await api.post('/pro/push/test')
    return true
  } catch (e) {
    erreur.value = e.response?.data?.message || 'Envoi de la notification d’essai impossible.'
    return false
  }
}

export function usePushPro() {
  return { etat, occupe, erreur, actif: computed(() => etat.value === 'actif'), verifier, activer, desactiver, tester }
}
