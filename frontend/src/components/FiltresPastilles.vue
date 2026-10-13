<script setup>
defineProps({
  modelValue: { type: String, required: true },
  nearestDisabled: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])
const filters = [
  { id: 'toutes', label: 'Toutes' },
  { id: 'ouvertes', label: 'Ouvertes maintenant' },
  { id: 'proches', label: 'Les plus proches' },
  { id: 'prix', label: 'Prix le plus bas' },
]
</script>

<template>
  <div class="filter-pills" role="group" aria-label="Filtrer ou trier les pharmacies">
    <button
      v-for="filter in filters"
      :key="filter.id"
      type="button"
      class="filter-pill"
      :class="{ 'filter-pill--active': modelValue === filter.id }"
      :disabled="filter.id === 'proches' && nearestDisabled"
      :aria-pressed="modelValue === filter.id"
      @click="emit('update:modelValue', filter.id)"
    >{{ filter.label }}</button>
  </div>
</template>

<style scoped>
.filter-pills { display: flex; gap: 8px; overflow-x: auto; padding: 2px 1px 7px; scrollbar-width: thin; }.filter-pill { flex: 0 0 auto; min-height: 44px; padding: 9px 13px; border: 1px solid var(--color-border); border-radius: var(--radius-full); background: var(--color-surface); color: var(--color-text); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }.filter-pill--active { border-color: var(--color-primary); background: var(--color-primary); color: #fff; }.filter-pill:disabled { color: var(--color-text-muted); opacity: .62; cursor: not-allowed; }
</style>
