<script setup>
import { ref } from 'vue'
import { useInstallation } from '../composables/useInstallation'

// toujours : afficher même après "Plus tard" (ex : page Profil)
const props = defineProps({ toujours: Boolean })
const { mode, aProposer, estIosSafari, installer, ignorer } = useInstallation()
const aideIos = ref(false)

function cliquer() {
  if (mode.value === 'bouton') installer()
  else aideIos.value = true
}
</script>

<template>
  <section v-if="props.toujours ? (mode === 'bouton' || mode === 'ios') : aProposer" class="installation" aria-label="Installer l’application">
    <img src="/images/icon-192.png" alt="" width="44" height="44" />
    <div class="texte">
      <strong>Installez BiKiS</strong>
      <small>Le logo sur votre écran d’accueil, ouverture en un geste, alertes de réservation.</small>
    </div>
    <div class="actions">
      <button type="button" class="installer" @click="cliquer">Installer</button>
      <button v-if="!props.toujours" type="button" class="plus-tard" @click="ignorer">Plus tard</button>
    </div>

    <!-- iPhone : marche à suivre -->
    <div v-if="aideIos" class="modal" role="dialog" aria-modal="true" aria-labelledby="ios-titre" @click.self="aideIos = false">
      <div class="modal__boite">
        <h2 id="ios-titre">Ajouter BiKiS à l’écran d’accueil</h2>
        <p v-if="!estIosSafari" class="note">Ouvrez d’abord cette page dans <strong>Safari</strong>.</p>
        <ol>
          <li>Touchez le bouton <strong>Partager</strong> <span class="pictogramme" aria-hidden="true">⬆︎</span> en bas de l’écran.</li>
          <li>Faites défiler et choisissez <strong>« Sur l’écran d’accueil »</strong>.</li>
          <li>Vérifiez le nom <strong>BiKiS</strong> puis touchez <strong>Ajouter</strong>.</li>
        </ol>
        <p class="note">Le logo BiKiS apparaît alors sur votre écran d’accueil, comme une application.</p>
        <button type="button" class="installer" @click="aideIos = false">J’ai compris</button>
      </div>
    </div>
  </section>
</template>

<style scoped>
.installation { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin: 0 0 16px; padding: 12px 14px; border: 1px solid var(--color-border); border-radius: 16px; background: var(--color-surface); text-align: left; }
.installation img { flex-shrink: 0; border-radius: 12px; box-shadow: 0 2px 8px rgb(0 0 0 / 12%); }
.texte { display: grid; flex: 1 1 180px; gap: 2px; }
.texte strong { color: var(--color-text); font-size: 15px; }
.texte small { color: var(--color-text-muted); font-size: 12px; line-height: 1.35; }
.actions { display: flex; align-items: center; gap: 6px; }
.installer { min-height: 40px; padding: 0 16px; border: 0; border-radius: 10px; background: var(--color-primary); color: #fff; font: inherit; font-size: 14px; font-weight: 800; cursor: pointer; }
.plus-tard { min-height: 40px; padding: 0 8px; border: 0; background: none; color: var(--color-text-muted); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.modal { position: fixed; inset: 0; z-index: 60; display: grid; align-items: end; justify-items: center; padding: 16px; background: rgb(0 0 0 / 45%); }
.modal__boite { display: grid; gap: 12px; width: min(100%, 440px); padding: 22px 20px; border-radius: 18px; background: var(--color-surface); color: var(--color-text); }
.modal__boite h2 { margin: 0; font-size: 18px; }
.modal__boite ol { display: grid; gap: 10px; margin: 0; padding-left: 20px; font-size: 15px; line-height: 1.4; }
.pictogramme { display: inline-grid; width: 24px; height: 24px; place-items: center; border-radius: 6px; background: var(--color-primary-light); color: var(--color-primary); }
.note { margin: 0; color: var(--color-text-muted); font-size: 13px; }
</style>
