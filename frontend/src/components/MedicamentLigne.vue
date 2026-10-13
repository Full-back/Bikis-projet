<script setup>
import { computed } from 'vue'
import { formatFcfa } from '../utils/formatFcfa'

const props = defineProps({
  medicine: { type: Object, required: true },
})

const isUnavailable = computed(() => props.medicine.stock === 'rupture')
const linePrice = computed(() => formatFcfa(props.medicine.prixUnitaire * props.medicine.quantity))
</script>

<template>
  <article class="medicine-line" :class="{ 'medicine-line--unavailable': isUnavailable }">
    <div class="medicine-line__main">
      <div class="medicine-line__heading">
        <h2><RouterLink class="medicine-name-link" :to="{ name: 'produit-detail', params: { code: medicine.id } }">{{ medicine.name }}</RouterLink></h2>
        <span v-if="medicine.stock === 'limite'" class="stock-label stock-label--limited">Stock limité</span>
        <span v-else-if="isUnavailable" class="stock-label stock-label--unavailable">Indisponible</span>
      </div>
      <p>{{ medicine.dosage }} · {{ medicine.quantity }} boîte{{ medicine.quantity > 1 ? 's' : '' }}</p>
      <p v-if="medicine.alternative" class="alternative">Alternative : {{ medicine.alternative }}</p>
    </div>
    <strong v-if="!isUnavailable" class="medicine-line__price">{{ linePrice }}</strong>
  </article>
</template>

<style scoped>
.medicine-line { display: flex; min-height: 80px; align-items: center; justify-content: space-between; gap: 12px; padding: 14px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface); text-align: left; }
.medicine-line--unavailable { border-color: var(--color-border); background: color-mix(in srgb, var(--color-text-muted) 10%, var(--color-bg)); color: var(--color-text); }
.medicine-line__main { min-width: 0; }.medicine-line__heading { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }.medicine-line h2 { margin: 0; color: var(--color-text); font-size: 14px; font-weight: 800; }.medicine-name-link { display: inline-flex; min-height: 44px; align-items: center; color: inherit; text-decoration: underline; text-decoration-color: var(--color-border); text-underline-offset: 3px; }.medicine-line p { margin: 5px 0 0; color: var(--color-text-muted); font-size: 12px; line-height: 1.35; }
.stock-label { display: inline-flex; min-height: 24px; align-items: center; padding: 3px 8px; border-radius: var(--radius-full); font-size: 10px; font-weight: 800; }.stock-label--limited { background: color-mix(in srgb, var(--color-accent) 24%, var(--color-bg)); color: var(--color-text); }.stock-label--unavailable { background: color-mix(in srgb, var(--color-text-muted) 14%, var(--color-bg)); color: var(--color-text); }.medicine-line .alternative { color: var(--color-text); font-weight: 700; }
.medicine-line__price { flex: 0 0 auto; color: var(--color-primary); font-size: 13px; }
</style>