<script setup>
import { formatFcfa } from '../utils/formatFcfa'

defineProps({
  pharmacy: { type: Object, required: true },
  hideDistance: { type: Boolean, default: false },
})

const emit = defineEmits(['select'])
</script>

<template>
  <button class="pharmacy-result surface" type="button" @click="emit('select', pharmacy)">
    <span class="pharmacy-result__heading"><strong>{{ pharmacy.name }}</strong><span class="pharmacy-status" :class="pharmacy.status === 'ouverte' ? 'pharmacy-status--open' : 'pharmacy-status--closed'">{{ pharmacy.status === 'ouverte' ? `Ouverte jusqu'à ${pharmacy.closingTime}` : 'Fermée' }}</span></span>
    <span v-if="!hideDistance" class="pharmacy-distance">{{ pharmacy.distanceKm.toFixed(1) }} km</span>
    <span class="pharmacy-result__footer">
      <span class="stock-badge" :class="pharmacy.stock === 'limite' ? 'stock-badge--limited' : 'stock-badge--available'">{{ pharmacy.stock === 'limite' ? 'Stock limité' : 'En stock' }}</span>
      <strong class="medicine-price">{{ formatFcfa(pharmacy.prixUnitaire) }}</strong>
      <span class="view-action" aria-hidden="true">Voir ›</span>
    </span>
  </button>
</template>

<style scoped>
.pharmacy-result { display: grid; width: 100%; min-height: 120px; gap: 12px; padding: 15px; border: 1px solid var(--color-border); color: var(--color-text); font: inherit; text-align: left; cursor: pointer; transition: border-color 150ms ease, transform 150ms ease; }.pharmacy-result:hover { border-color: var(--color-primary); }.pharmacy-result:active { transform: scale(.99); }.pharmacy-result__heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }.pharmacy-result__heading > strong { font-size: 14px; }.pharmacy-status { flex: 0 0 auto; padding: 5px 8px; border-radius: var(--radius-full); font-size: 10px; font-weight: 800; }.pharmacy-status--open { background: var(--color-primary-light); color: var(--color-primary); }.pharmacy-status--closed { background: color-mix(in srgb, var(--color-text-muted) 14%, var(--color-bg)); color: var(--color-text); }.pharmacy-distance { color: var(--color-text-muted); font-size: 12px; }.pharmacy-result__footer { display: flex; min-height: 32px; align-items: center; gap: 9px; }.stock-badge { padding: 5px 8px; border-radius: var(--radius-full); font-size: 10px; font-weight: 800; }.stock-badge--available { background: var(--color-primary-light); color: var(--color-primary); }.stock-badge--limited { background: color-mix(in srgb, var(--color-accent) 26%, var(--color-bg)); color: var(--color-text); }.medicine-price { margin-left: auto; color: var(--color-primary); font-size: 13px; }.view-action { min-width: 44px; min-height: 44px; display: grid; place-items: center; color: var(--color-primary); font-size: 12px; font-weight: 800; }
</style>
