import { createWorker } from 'tesseract.js'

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

export async function readPrescription(compressedImage) {
  const worker = await createWorker('fra')
  try {
    const { data } = await worker.recognize(compressedImage)
    const lines = [...new Set(data.text
      .split(/\r?\n/)
      .map((line) => line.replace(/\s+/g, ' ').trim())
      .filter((line) => line.length >= 4 && /[a-zA-ZÀ-ÿ]/.test(line)))].slice(0, 30)

    return lines.map((line, index) => {
      const dosageMatch = line.match(/\b\d+(?:[.,]\d+)?\s?(?:mg|g|ml|µg|mcg|ui|%)\b/i)
      const formMatch = line.match(/\b(gélules?|capsules?|comprimés?|sirop|solution|pommade|crème|sachets?)\b/i)
      return {
        id: `ocr-${Date.now()}-${index}`,
        name: dosageMatch ? line.replace(dosageMatch[0], '').trim() : line,
        dosage: dosageMatch?.[0] ?? '',
        form: formMatch?.[0] ?? '',
        quantity: 1,
      }
    }).filter((medicine) => medicine.name)
  } finally {
    await worker.terminate()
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
