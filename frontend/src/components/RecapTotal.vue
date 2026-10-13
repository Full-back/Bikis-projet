<script setup>
import { computed } from 'vue'
import { formatFcfa } from '../utils/formatFcfa'

const props = defineProps({
  total: { type: Number, required: true },
  availableCount: { type: Number, required: true },
  totalCount: { type: Number, required: true },
})

const formattedTotal = computed(() => formatFcfa(props.total))
</script>

<template>
  <section class="total-recap surface" aria-label="Récapitulatif du prix">
    <div class="total-recap__amount"><span>Total estimé</span><strong>{{ formattedTotal }}</strong></div>
    <p>{{ availableCount }} médicament{{ availableCount > 1 ? 's' : '' }} sur {{ totalCount }} pris en compte.</p>
    <small>Prix indicatifs, confirmés par la pharmacie.</small>
  </section>
</template>

<style scoped>
.total-recap { display: grid; gap: 7px; margin-top: 14px; padding: 16px; text-align: left; }.total-recap__amount { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }.total-recap__amount span { color: var(--color-text); font-size: 14px; font-weight: 800; }.total-recap__amount strong { color: var(--color-primary); font-size: 18px; }.total-recap p, .total-recap small { color: var(--color-text-muted); font-size: 11px; }.total-recap small { font-size: 10px; }
</style>