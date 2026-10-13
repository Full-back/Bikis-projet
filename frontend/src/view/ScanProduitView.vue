<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import { BrowserMultiFormatReader } from '@zxing/browser'
import { BarcodeFormat, DecodeHintType } from '@zxing/library'
import { getCodesDemonstration } from '../services/produitService'

const router = useRouter()
const route = useRoute()
const videoElement = ref(null)
const manualCode = ref('')
const isManualEntryOpen = ref(false)
const isTorchAvailable = ref(false)
const isTorchOn = ref(false)
const errorMessage = ref('')
const isReading = ref(false)
const manualError = ref('')
const demonstrationCodes = import.meta.env.DEV ? getCodesDemonstration() : []
let detector = null
let reader = null
let readerControls = null
let videoStream = null
let animationFrame = 0
let scanStopped = false
let navigationStarted = false
let directEntry = false
let cameraSession = 0
let cameraWatchdog = 0

async function arreterCamera() {
  cameraSession += 1
  scanStopped = true
  if (animationFrame) cancelAnimationFrame(animationFrame)
  animationFrame = 0
  if (cameraWatchdog) clearTimeout(cameraWatchdog)
  cameraWatchdog = 0
  try {
    readerControls?.stop()
  } catch {
    // Le lecteur peut déjà être arrêté.
  }
  readerControls = null
  try {
    reader?.reset()
  } catch {
    // Le lecteur peut ne pas avoir démarré.
  }
  reader = null
  videoStream?.getTracks().forEach((track) => {
    try {
      track.stop()
    } catch {
      // Une piste déjà arrêtée n’empêche pas la sortie de l’écran.
    }
  })
  videoStream = null
  detector = null
  if (videoElement.value) videoElement.value.srcObject = null
}

function checkCameraFrame(sessionId, deadline) {
  if (sessionId !== cameraSession || scanStopped) return
  const video = videoElement.value
  if (video && video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA && video.videoWidth > 0 && video.videoHeight > 0) {
    clearTimeout(cameraWatchdog)
    cameraWatchdog = 0
    return
  }
  if (Date.now() >= deadline) {
    void arreterCamera().finally(() => {
      errorMessage.value = 'Aucune image reçue de la caméra. Réessayez ou saisissez le code à la main.'
      isReading.value = false
    })
    return
  }
  cameraWatchdog = window.setTimeout(() => checkCameraFrame(sessionId, deadline), 100)
}

function submitProductCode(rawCode) {
  const cleanCode = String(rawCode ?? '').replace(/[\s-]/g, '')
  if (!/^\d{8,14}$/.test(cleanCode)) {
    manualError.value = 'Entrez un code de 8 à 14 chiffres.'
    return
  }
  if (navigationStarted) return
  navigationStarted = true
  scanStopped = true
  void arreterCamera()
  if (navigator.vibrate) navigator.vibrate(80)
  router.push({ name: 'produit-detail', params: { code: cleanCode }, query: { origin: 'scan' } })
}

async function scanWithDetector(sessionId) {
  if (scanStopped || !detector || !videoElement.value || sessionId !== cameraSession) return
  try {
    const results = await detector.detect(videoElement.value)
    if (sessionId !== cameraSession) return
    if (results.length) {
      submitProductCode(results[0].rawValue)
      return
    }
  } catch {
    errorMessage.value = 'Le scan a rencontré un problème. Saisissez le code manuellement.'
  }
  if (!scanStopped && sessionId === cameraSession) animationFrame = requestAnimationFrame(() => scanWithDetector(sessionId))
}

async function startFallbackReader(sessionId) {
  const hints = new Map()
  hints.set(DecodeHintType.POSSIBLE_FORMATS, [
    BarcodeFormat.EAN_13,
    BarcodeFormat.EAN_8,
    BarcodeFormat.CODE_128,
    BarcodeFormat.QR_CODE,
    BarcodeFormat.DATA_MATRIX,
  ])
  const activeReader = new BrowserMultiFormatReader(hints)
  reader = activeReader
  const controls = await activeReader.decodeFromVideoElement(videoElement.value, (result) => {
    if (result && !scanStopped && sessionId === cameraSession) submitProductCode(result.getText())
  })
  if (sessionId !== cameraSession) {
    controls.stop()
    activeReader.reset()
    return
  }
  readerControls = controls
}

async function startCamera() {
  await arreterCamera()
  scanStopped = false
  navigationStarted = false
  errorMessage.value = ''
  const sessionId = cameraSession
  cameraWatchdog = window.setTimeout(() => checkCameraFrame(sessionId, Date.now() + 3000), 3000)

  if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
    errorMessage.value = import.meta.env.DEV
      ? 'La caméra nécessite HTTPS. En développement, utilisez localhost ou activez HTTPS.'
      : 'La caméra nécessite une connexion HTTPS.'
    return
  }

  if (!navigator.mediaDevices?.getUserMedia) {
    errorMessage.value = 'Aucune caméra disponible. Saisissez le code du produit.'
    return
  }

  const frameDeadline = Date.now() + 3000
  cameraWatchdog = window.setTimeout(() => checkCameraFrame(sessionId, frameDeadline), 100)
  isReading.value = true
  try {
    const acquiredStream = await navigator.mediaDevices.getUserMedia({
      audio: false,
      video: { facingMode: { ideal: 'environment' } },
    })
    if (sessionId !== cameraSession) {
      acquiredStream.getTracks().forEach((track) => track.stop())
      return
    }
    videoStream = acquiredStream
    videoElement.value.srcObject = videoStream
    await videoElement.value.play()
    if (sessionId !== cameraSession) {
      acquiredStream.getTracks().forEach((track) => track.stop())
      return
    }
    const track = videoStream.getVideoTracks()[0]
    isTorchAvailable.value = Boolean(track?.getCapabilities?.().torch)

    if ('BarcodeDetector' in window) {
      try {
        const available = await window.BarcodeDetector.getSupportedFormats()
        const formats = ['ean_13', 'ean_8', 'code_128', 'qr_code', 'data_matrix']
          .filter((format) => available.includes(format))
        if (formats.length === 5) {
          detector = new window.BarcodeDetector({ formats })
          animationFrame = requestAnimationFrame(() => scanWithDetector(sessionId))
          return
        }
      } catch {
        detector = null
      }
    }

    await startFallbackReader(sessionId)
  } catch (error) {
    if (sessionId !== cameraSession) return
    await arreterCamera()
    if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
      errorMessage.value = 'Autorisez l’accès à la caméra pour scanner un produit.'
    } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
      errorMessage.value = 'Aucune caméra disponible. Saisissez le code du produit.'
    } else {
      errorMessage.value = 'La caméra ne peut pas démarrer. Réessayez ou saisissez le code manuellement.'
    }
  } finally {
    isReading.value = false
  }
}

async function toggleTorch() {
  const track = videoStream?.getVideoTracks()[0]
  if (!track || !isTorchAvailable.value) return
  isTorchOn.value = !isTorchOn.value
  try {
    await track.applyConstraints({ advanced: [{ torch: isTorchOn.value }] })
  } catch {
    isTorchOn.value = false
    isTorchAvailable.value = false
  }
}

async function retour() {
  try {
    await Promise.race([
      arreterCamera(),
      new Promise((resolve) => window.setTimeout(resolve, 300)),
    ])
  } catch (error) {
    console.warn('Arrêt caméra ignoré :', error)
  }
  if (router.options.history.state?.back) router.back()
  else router.push({ name: 'home' })
}

function submitManualCode() {
  manualError.value = ''
  submitProductCode(manualCode.value)
}

function openManualEntry() {
  isManualEntryOpen.value = true
  manualError.value = ''
  errorMessage.value = ''
  void arreterCamera()
}

function closeManualEntry() {
  isManualEntryOpen.value = false
  manualError.value = ''
  startCamera()
}

function handleSystemBack() {
  if (!directEntry || router.currentRoute.value.name !== 'scan-produit') return
  if (!router.options.history.state?.back) router.replace({ name: 'home' })
}

onMounted(() => {
  directEntry = !router.options.history.state?.back
  if (directEntry) {
    window.history.pushState({ ...window.history.state, directScanEntry: true }, '', window.location.href)
    window.addEventListener('popstate', handleSystemBack)
  }
  if (route.query.mode === 'manual') openManualEntry()
  else startCamera()
})
onBeforeRouteLeave(async () => {
  window.removeEventListener('popstate', handleSystemBack)
  await arreterCamera()
})
onBeforeUnmount(() => {
  window.removeEventListener('popstate', handleSystemBack)
  void arreterCamera()
})
</script>

<template>
  <main class="product-scanner">
    <video ref="videoElement" class="camera-video" autoplay muted playsinline aria-label="Aperçu de la caméra"></video>
    <div class="camera-shade" aria-hidden="true"></div>
    <button class="scanner-icon-button scanner-back-button" type="button" aria-label="Retour" @click="retour">‹</button>
    <header class="scanner-toolbar">
      <h1>Scanner un produit</h1>
      <button v-if="isTorchAvailable" class="scanner-icon-button" type="button" :aria-label="isTorchOn ? 'Éteindre la lampe' : 'Allumer la lampe'" :aria-pressed="isTorchOn" @click="toggleTorch">☼</button>
      <span v-else class="toolbar-placeholder" aria-hidden="true"></span>
    </header>

    <section class="scanner-center" aria-live="polite">
      <template v-if="!isManualEntryOpen && !errorMessage">
        <div class="viewfinder" aria-hidden="true"><span></span></div>
        <p>Placez le code dans le cadre</p>
      </template>
      <form v-if="isManualEntryOpen" class="manual-entry" @submit.prevent="submitManualCode">
        <label for="product-code">Saisir le code du produit</label>
        <input id="product-code" v-model="manualCode" autocomplete="off" inputmode="numeric" placeholder="Code-barres ou QR code" @input="manualError = ''" />
        <p v-if="manualError" class="manual-error" role="alert">{{ manualError }}</p>
        <button class="manual-submit" type="submit" :disabled="!manualCode.trim()">Rechercher</button>
        <div v-if="demonstrationCodes.length" class="demo-codes"><strong>Codes de démonstration</strong><button v-for="item in demonstrationCodes" :key="item.code" type="button" @click="manualCode = item.code; submitManualCode()">{{ item.name }} · {{ item.code }}</button></div>
      </form>
      <div v-if="errorMessage && !isManualEntryOpen" class="camera-error" role="alert">
        <p>{{ errorMessage }}</p>
        <button class="retry-button" type="button" :disabled="isReading" @click="startCamera">Réessayer</button>
        <button class="manual-link" type="button" @click="openManualEntry">Saisir le code à la main</button>
      </div>
    </section>

    <footer class="scanner-footer">
      <button v-if="!isManualEntryOpen && !errorMessage" class="manual-link" type="button" @click="openManualEntry">Saisir le code à la main</button>
      <button v-if="isManualEntryOpen" class="manual-link" type="button" @click="closeManualEntry">Revenir au scan caméra</button>
    </footer>
  </main>
</template>

<style scoped>
.product-scanner { position: fixed; inset: 0; z-index: 30; overflow: hidden; background: #07140f; color: #fff; font-family: var(--font-base); }
.camera-video, .camera-shade { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }.camera-video { object-fit: cover; background: #07140f; }.camera-shade { background: linear-gradient(180deg, rgb(0 0 0 / 58%), transparent 28%, transparent 60%, rgb(0 0 0 / 68%)); }
.scanner-toolbar { position: fixed; z-index: 5; top: max(12px, env(safe-area-inset-top)); right: 16px; left: 16px; display: grid; grid-template-columns: 48px 1fr 48px; align-items: center; gap: 12px; pointer-events: none; }.scanner-toolbar h1 { grid-column: 2; margin: 0; color: #fff; font-size: 17px; font-weight: 800; text-align: center; pointer-events: none; }.scanner-icon-button { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid rgb(255 255 255 / 48%); border-radius: var(--radius-full); background: rgb(0 0 0 / 58%); color: #fff; font-size: 29px; cursor: pointer; pointer-events: auto; }.scanner-back-button { position: fixed; z-index: 10; top: max(12px, env(safe-area-inset-top)); left: 16px; min-width: 48px; min-height: 48px; pointer-events: auto; }.toolbar-placeholder { grid-column: 3; width: 48px; height: 48px; }
.scanner-center { position: absolute; inset: 0; display: grid; align-content: center; justify-items: center; gap: 18px; padding: 90px 24px; pointer-events: none; }.scanner-center > p { margin: 4px 0 0; color: #fff; font-size: 15px; font-weight: 700; text-align: center; text-shadow: 0 1px 5px #000; pointer-events: none; }.viewfinder { position: relative; width: min(76vw, 310px); height: 210px; border: 2px solid rgb(255 255 255 / 92%); border-radius: 18px; box-shadow: 0 0 0 999px rgb(0 0 0 / 30%); pointer-events: none; }.viewfinder::before, .viewfinder::after, .viewfinder span::before, .viewfinder span::after { position: absolute; width: 26px; height: 26px; border-color: var(--color-accent); border-style: solid; content: ''; pointer-events: none; }.viewfinder::before { top: -3px; left: -3px; border-width: 4px 0 0 4px; border-radius: 14px 0 0; }.viewfinder::after { top: -3px; right: -3px; border-width: 4px 4px 0 0; border-radius: 0 14px 0 0; }.viewfinder span::before { bottom: -3px; left: -3px; border-width: 0 0 4px 4px; border-radius: 0 0 0 14px; }.viewfinder span::after { right: -3px; bottom: -3px; border-width: 0 4px 4px 0; border-radius: 0 0 14px; }
.scanner-footer { position: absolute; z-index: 4; right: 16px; bottom: max(22px, env(safe-area-inset-bottom)); left: 16px; display: flex; justify-content: center; pointer-events: none; }.manual-link { min-height: 44px; padding: 10px 14px; border: 0; background: transparent; color: #fff; font: inherit; font-size: 14px; font-weight: 800; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; text-shadow: 0 1px 5px #000; pointer-events: auto; }
.manual-entry, .camera-error { display: grid; width: min(100%, 380px); max-height: min(80svh, 620px); gap: 12px; overflow-y: auto; padding: 20px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface); color: var(--color-text); text-align: left; pointer-events: auto; }.manual-entry label { font-size: 14px; font-weight: 800; }.manual-entry input { width: 100%; min-height: 48px; padding: 10px 12px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); background: var(--color-bg); color: var(--color-text); font: inherit; font-size: 15px; }.manual-submit, .retry-button { min-height: 48px; border: 0; border-radius: var(--radius-sm); background: var(--color-primary); color: #fff; font: inherit; font-weight: 800; cursor: pointer; pointer-events: auto; }.manual-submit:disabled { background: #6b7570; cursor: not-allowed; }.camera-error p { margin: 0; font-size: 14px; line-height: 1.5; pointer-events: none; }.camera-error .manual-link { justify-self: center; color: var(--color-primary); text-shadow: none; }.retry-button:disabled { opacity: .65; }
</style>
