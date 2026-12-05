<script setup>
// Fenêtre de saisie du motif (suspension d'une pharmacie ou d'un compte, refus d'une inscription)
defineProps({ titre: { type: String, required: true }, texte: { type: String, default: '' }, bouton: { type: String, default: 'Suspendre' }, erreur: { type: String, default: '' }, chargement: Boolean })
const motif = defineModel({ type: String, default: '' })
defineEmits(['fermer', 'confirmer'])
</script>

<template>
  <div class="pro-modal" role="dialog" aria-modal="true" aria-labelledby="motif-titre" @click.self="$emit('fermer')" @keydown.esc="$emit('fermer')">
    <form class="pro-modal__box" @submit.prevent="$emit('confirmer')">
      <h2 id="motif-titre">{{ titre }}</h2>
      <p v-if="texte" class="adm-muted">{{ texte }}</p>
      <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
      <label class="pro-label">Motif (visible par l’intéressé)
        <textarea v-model="motif" class="pro-input" rows="3" maxlength="255" required style="padding-top: 10px" />
      </label>
      <div class="pro-modal__actions">
        <button type="button" class="pro-btn pro-btn--ghost" @click="$emit('fermer')">Annuler</button>
        <button type="submit" class="pro-btn pro-btn--danger" :disabled="chargement">{{ bouton }}</button>
      </div>
    </form>
  </div>
</template>
