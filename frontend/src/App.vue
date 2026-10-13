<script setup>
import { onErrorCaptured, ref } from 'vue'
import SplashScreen from './view/SplashScreen.vue'

const showSplash = ref(true)
const appError = ref(null)

function finishSplash() {
  showSplash.value = false
}

function reloadApp() {
  window.location.reload()
}

onErrorCaptured((error, instance, info) => {
  console.error('Erreur de rendu Bikis:', error)
  console.error('Instance:', instance)
  console.error('Info:', info)
  appError.value = error
  return false
})
</script>

<template>
  <main v-if="appError" class="app-fallback">
    <div class="app-fallback__card">
      <h1>Un problème est survenu</h1>
      <p>La page a rencontré une erreur. Veuillez recharger l’application.</p>
      <button type="button" @click="reloadApp">Recharger</button>
    </div>
  </main>

  <template v-else>
    <SplashScreen v-if="showSplash" @finish="finishSplash" />
    <RouterView v-else />
  </template>
</template>

<style scoped>
.app-fallback {
  display: grid;
  min-height: 100vh;
  place-items: center;
  padding: 24px;
  background: var(--color-bg);
}

.app-fallback__card {
  width: min(100%, 420px);
  padding: 28px 24px;
  border-radius: 20px;
  background: var(--color-surface);
  box-shadow: 0 16px 40px rgb(31 92 76 / 0.08);
  text-align: center;
}

.app-fallback__card h1 {
  margin: 0 0 10px;
  color: var(--color-primary);
  font-size: 1.6rem;
}

.app-fallback__card p {
  margin: 0 0 22px;
  color: var(--color-text-muted);
  line-height: 1.5;
}

.app-fallback__card button {
  width: 100%;
  min-height: 48px;
  border: 0;
  border-radius: var(--radius-sm);
  background: var(--color-primary);
  color: #fff;
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}
</style>
