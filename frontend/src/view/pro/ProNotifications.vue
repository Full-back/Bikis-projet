<script setup>
import { onMounted, ref } from 'vue'
import { usePushPro } from '../../composables/usePushPro'

const { etat, occupe, erreur, verifier, activer, desactiver, tester } = usePushPro()
const testEnvoye = ref(false)

async function envoyerTest() {
  testEnvoye.value = false
  testEnvoye.value = await tester()
}

onMounted(verifier)
</script>

<template>
  <section class="pro-card notif">
    <h2>Notifications de réservation</h2>
    <p class="muted">Recevez une alerte sur cet appareil dès qu’un client réserve, même quand Bikis Pro est fermé.</p>

    <p v-if="erreur" class="pro-error" role="alert">{{ erreur }}</p>
    <p v-if="testEnvoye" class="pro-success" role="status">Notification d’essai envoyée : elle doit apparaître dans quelques secondes.</p>

    <template v-if="etat === 'chargement'"><p class="muted">Vérification…</p></template>
    <p v-else-if="etat === 'non-supporte'" class="muted">Ce navigateur ne gère pas les notifications. Sur iPhone, ajoutez d’abord Bikis à l’écran d’accueil (Partager → « Sur l’écran d’accueil »).</p>
    <p v-else-if="etat === 'indisponible'" class="muted">Les notifications ne sont pas encore configurées sur le serveur Bikis.</p>
    <p v-else-if="etat === 'refuse'" class="pro-error">Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages du navigateur (icône 🔒 à gauche de l’adresse), puis rechargez la page.</p>

    <div v-else class="ligne">
      <span class="pro-tag" :class="etat === 'actif' ? 'tone-success' : 'tone-muted'">{{ etat === 'actif' ? 'Activées sur cet appareil' : 'Désactivées' }}</span>
      <button v-if="etat !== 'actif'" type="button" class="pro-btn pro-btn--small" :disabled="occupe" @click="activer">{{ occupe ? 'Activation…' : 'Activer' }}</button>
      <template v-else>
        <button type="button" class="pro-btn pro-btn--small pro-btn--ghost" @click="envoyerTest">Envoyer un test</button>
        <button type="button" class="lien" :disabled="occupe" @click="desactiver">Désactiver</button>
      </template>
    </div>
  </section>
</template>

<style scoped>
.notif { display: grid; gap: 10px; align-content: start; }
.notif h2 { margin: 0; }
.muted { margin: 0; color: var(--color-text-muted); font-size: 13px; line-height: 1.45; }
.pro-error, .pro-success { margin: 0; }
.ligne { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.lien { border: 0; background: none; color: var(--color-danger); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
</style>
