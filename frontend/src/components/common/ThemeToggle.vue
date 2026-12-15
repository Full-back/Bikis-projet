<script setup>
import { useTheme } from '../../composables/useTheme'

// Bouton rond : bascule rapide clair <-> sombre (le choix « Automatique » est dans le Profil)
const { estSombre, basculer } = useTheme()
</script>

<template>
  <button
    class="theme-toggle" type="button"
    :aria-label="estSombre ? 'Activer le mode clair' : 'Activer le mode sombre'"
    :title="estSombre ? 'Mode clair' : 'Mode sombre'"
    @click="basculer"
  >
    <!-- Soleil en mode sombre, lune en mode clair -->
    <svg v-if="estSombre" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></svg>
    <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" /></svg>
  </button>
</template>

<style scoped>
.theme-toggle { display: grid; flex-shrink: 0; width: 40px; height: 40px; place-items: center; border: 1px solid var(--color-border); border-radius: 50%; background: var(--color-surface); color: var(--color-text); cursor: pointer; transition: background .15s, transform .15s; }
.theme-toggle:hover { background: var(--color-primary-light); }
.theme-toggle:active { transform: scale(.94); }
.theme-toggle svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 2; }
</style>
