import { computed, ref } from 'vue'
import { useAuthStore } from '../stores/authStore'
import { useReservationsStore } from '../stores/reservationsStore'
import { conseilDuJour } from '../data/conseilsSante'
import { useRappels } from './useRappels'

const CLE_LUES = 'bikis_notifications_lues'

// Partagé entre tous les composants (une seule liste "lues" pour toute l'app)
const lues = ref(new Set(JSON.parse(localStorage.getItem(CLE_LUES) ?? '[]')))

function sauverLues() {
  // On ne garde que les 100 dernières pour ne pas remplir le stockage
  localStorage.setItem(CLE_LUES, JSON.stringify([...lues.value].slice(-100)))
}

/**
 * Regroupe les notifications de Bikis :
 *  - reservation : réservation prête à récupérer (compte connecté)
 *  - rappel      : rappel de prise de médicament (à brancher quand la fonction existera)
 *  - conseil     : Astuce Bikis du jour (pour tout le monde)
 */
export function useNotifications() {
  const auth = useAuthStore()
  const reservations = useReservationsStore()
  const rappels = useRappels()

  const notifications = computed(() => {
    const liste = []

    if (auth.isAuthenticated) {
      for (const reservation of reservations.reservations.filter((r) => r.statut === 'prete')) {
        liste.push({
          id: `reservation-${reservation.id}-prete`,
          type: 'reservation',
          titre: 'Réservation prête',
          texte: `À récupérer chez ${reservation.pharmacie.name} · code ${reservation.codeRetrait}`,
          lien: { name: 'reservation-detail', params: { id: reservation.id } },
        })
      }
    }

    // Rappels de prise : enregistrés sur l'appareil, donc visibles même sans compte
    for (const prise of rappels.prisesEnAttente.value) {
      liste.push({
        id: `rappel-${prise.rappelId}-${rappels.aujourdhui.value}-${prise.heure}`,
        type: 'rappel',
        titre: `Prise de ${prise.heure.replace(':', 'h')}`,
        texte: [prise.medicament, prise.dose].filter(Boolean).join(' · '),
        lien: { name: 'reminder' },
      })
    }

    const conseil = conseilDuJour()
    const jour = new Date().toLocaleDateString('fr-CA') // AAAA-MM-JJ en heure locale
    liste.push({
      id: `conseil-${jour}`,
      type: 'conseil',
      titre: `Astuce Bikis · ${conseil.titre}`,
      texte: conseil.texte,
      lien: null,
    })

    return liste.map((notification) => ({ ...notification, lue: lues.value.has(notification.id) }))
  })

  const nonLues = computed(() => notifications.value.filter((notification) => !notification.lue).length)

  function marquerLue(id) {
    lues.value = new Set([...lues.value, id])
    sauverLues()
  }

  function toutMarquerLu() {
    lues.value = new Set([...lues.value, ...notifications.value.map((notification) => notification.id)])
    sauverLues()
  }

  return { notifications, nonLues, marquerLue, toutMarquerLu }
}
