import api from './api'

const brazzaville = { latitude: -4.2634, longitude: 15.2429 }
const overpassEndpoint = 'https://overpass-api.de/api/interpreter'

export async function compressPrescriptionImage(file) {
  const image = typeof createImageBitmap === 'function'
    ? await createImageBitmap(file)
    : await new Promise((resolve, reject) => {
      const objectUrl = URL.createObjectURL(file)
      const element = new Image()
      element.onload = () => {
        URL.revokeObjectURL(objectUrl)
        resolve({ width: element.naturalWidth, height: element.naturalHeight, source: element, close() {} })
      }
      element.onerror = () => {
        URL.revokeObjectURL(objectUrl)
        reject(new Error('Impossible de lire cette image.'))
      }
      element.src = objectUrl
    })
  const scale = Math.min(1, 1600 / image.width)
  const canvas = document.createElement('canvas')
  canvas.width = Math.round(image.width * scale)
  canvas.height = Math.round(image.height * scale)

  const context = canvas.getContext('2d')
  if (!context) {
    image.close()
    throw new Error('Impossible de préparer la photo sur cet appareil.')
  }

  context.drawImage(image.source ?? image, 0, 0, canvas.width, canvas.height)
  image.close()

  const blob = await new Promise((resolve, reject) => {
    canvas.toBlob((result) => {
      if (result) resolve(result)
      else reject(new Error('La compression de la photo a échoué.'))
    }, 'image/jpeg', 0.8)
  })

  return new File([blob], 'ordonnance.jpg', { type: 'image/jpeg' })
}

function messageErreur(error, defaut) {
  if (!error.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.'
  if (error.response.status === 429) return 'Trop de demandes. Patientez une minute.'
  return defaut
}

/**
 * Envoie la photo (déjà compressée) au serveur, qui la fait lire par Claude
 * puis reconnaît les médicaments. Nécessite d'être connecté.
 * POST /api/ordonnances/scan
 * @returns {Promise<{ordonnance: boolean, reconnus: Array, non_reconnus: string[]}>}
 */
export async function scannerOrdonnance(compressedImage) {
  const formData = new FormData()
  formData.append('image', compressedImage)

  try {
    // Claude peut mettre jusqu'à ~1 minute sur une ordonnance difficile
    const { data } = await api.post('/ordonnances/scan', formData, { timeout: 90000 })
    return data
  } catch (error) {
    const status = error.response?.status
    if (status === 401) throw new Error('Connectez-vous pour scanner une ordonnance.')
    if (status === 422) throw new Error('Image refusée : utilisez une photo JPEG ou PNG de moins de 5 Mo.')
    if (status === 429) throw new Error('Limite de 10 scans par heure atteinte. Réessayez plus tard.')
    if (status === 503) {
      // IA non configurée ou en panne : la vue bascule sur la lecture gratuite
      const unavailable = new Error(error.response.data?.message ?? 'Lecture par IA indisponible.')
      unavailable.iaIndisponible = true
      throw unavailable
    }
    throw new Error(messageErreur(error, 'La lecture de l’ordonnance a échoué. Réessayez.'))
  }
}

/**
 * Solution gratuite de secours : lit le texte SUR L'APPAREIL avec Tesseract.
 * Renvoie les lignes brutes, à envoyer ensuite à analyserLignes().
 * Moins fiable que Claude, surtout sur l'écriture manuscrite.
 * @returns {Promise<string[]>}
 */
export async function readPrescription(compressedImage) {
  // Import à la demande : Tesseract (lourd) n'est chargé que s'il sert vraiment
  const { createWorker } = await import('tesseract.js')
  const worker = await createWorker('fra')
  try {
    const { data } = await worker.recognize(compressedImage)
    return [...new Set(data.text
      .split(/\r?\n/)
      .map((line) => line.replace(/\s+/g, ' ').trim().slice(0, 200))
      .filter((line) => line.length >= 3 && /[a-zA-ZÀ-ÿ]/.test(line)))].slice(0, 40)
  } finally {
    await worker.terminate()
  }
}

/**
 * Envoie les lignes lues au serveur, qui les rapproche des médicaments connus.
 * POST /api/ordonnances/analyser
 * @returns {Promise<{reconnus: Array, non_reconnus: string[]}>}
 */
export async function analyserLignes(lignes) {
  try {
    const { data } = await api.post('/ordonnances/analyser', { lignes })
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'L’analyse de l’ordonnance a échoué. Réessayez.'))
  }
}

/**
 * Pharmacies qui ont les médicaments de la liste (score 3/3, 2/3...), triées.
 * POST /api/ordonnances/disponibilites
 * @param {string[]} slugs  Identifiants des médicaments, ex : ["amoxicilline"]
 * @param {{lat:number,lng:number}|null} position
 */
export async function verifierDisponibilites(slugs, position = null) {
  try {
    const { data } = await api.post('/ordonnances/disponibilites', {
      medicaments: slugs,
      ...(position ? { lat: position.lat, lng: position.lng } : {}),
    })
    return data
  } catch (error) {
    throw new Error(messageErreur(error, 'La vérification en pharmacie a échoué. Réessayez.'))
  }
}

export function getBrowserLocation() {
  if (!navigator.geolocation) return Promise.resolve({ ...brazzaville, isFallback: true })

  return new Promise((resolve) => {
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => resolve({ latitude: coords.latitude, longitude: coords.longitude, isFallback: false }),
      () => resolve({ ...brazzaville, isFallback: true }),
      { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 },
    )
  })
}

function distanceInKilometers(origin, destination) {
  const radians = (degrees) => (degrees * Math.PI) / 180
  const latitudeDifference = radians(destination.latitude - origin.latitude)
  const longitudeDifference = radians(destination.longitude - origin.longitude)
  const arc = Math.sin(latitudeDifference / 2) ** 2
    + Math.cos(radians(origin.latitude))
    * Math.cos(radians(destination.latitude))
    * Math.sin(longitudeDifference / 2) ** 2

  return 6371 * 2 * Math.atan2(Math.sqrt(arc), Math.sqrt(1 - arc))
}

export async function findNearbyPharmacies(location) {
  const radius = 10000
  const query = `[out:json][timeout:25];(nwr["amenity"="pharmacy"](around:${radius},${location.latitude},${location.longitude});nwr["healthcare"="pharmacy"](around:${radius},${location.latitude},${location.longitude}););out center tags;`
  const controller = new AbortController()
  const timeout = window.setTimeout(() => controller.abort(), 30000)

  try {
    const response = await fetch(overpassEndpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'text/plain;charset=UTF-8' },
      body: query,
      signal: controller.signal,
    })
    if (!response.ok) throw new Error('Le service cartographique est momentanément indisponible.')

    const { elements } = await response.json()
    const uniquePlaces = new Map()

    for (const element of elements ?? []) {
      const latitude = element.lat ?? element.center?.lat
      const longitude = element.lon ?? element.center?.lon
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) continue

      const tags = element.tags ?? {}
      uniquePlaces.set(`${element.type}/${element.id}`, {
        id: `${element.type}-${element.id}`,
        name: tags.name ?? tags.brand ?? 'Pharmacie sans nom indiqué',
        latitude,
        longitude,
        distance: distanceInKilometers(location, { latitude, longitude }),
        phone: tags.phone ?? tags['contact:phone'] ?? '',
        address: [tags['addr:street'], tags['addr:city']].filter(Boolean).join(', '),
        mapUrl: `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=18/${latitude}/${longitude}`,
      })
    }

    return [...uniquePlaces.values()].sort((first, second) => first.distance - second.distance)
  } catch (error) {
    if (error.name === 'AbortError') throw new Error('La recherche a pris trop de temps. Réessayez.')
    throw error
  } finally {
    window.clearTimeout(timeout)
  }
}

export const defaultPrescriptionLocation = brazzaville
