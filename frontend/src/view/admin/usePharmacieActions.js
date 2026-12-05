import { inject, ref } from 'vue'
import { activerPharmacie, reactiverPharmacie, suspendrePharmacie } from '../../services/adminService'

export const STATUTS_PHARMACIE = {
  en_attente: { label: 'En attente', tone: 'tone-warning' },
  active: { label: 'Active', tone: 'tone-success' },
  suspendue: { label: 'Suspendue', tone: 'tone-danger' },
}

/**
 * Actions communes à la liste et à la fiche d'une pharmacie.
 * apresAction(pharmacieMiseAJour) est appelé après chaque succès.
 */
export function usePharmacieActions(apresAction) {
  const admin = inject('admin', { rafraichirCompteur: () => {} })
  const enCours = ref(null) // id de la pharmacie en cours de traitement
  const erreur = ref('')
  const message = ref('')
  const fenetre = ref(null) // pharmacie à suspendre / refuser (fenêtre du motif)
  const motif = ref('')

  async function executer(pharmacie, action, texte) {
    enCours.value = pharmacie.id
    erreur.value = ''
    message.value = ''
    try {
      const resultat = await action()
      message.value = texte
      await apresAction(resultat)
      admin.rafraichirCompteur()
      return true
    } catch (e) {
      erreur.value = e.message
      return false
    } finally {
      enCours.value = null
    }
  }

  // N'importe qui peut s'inscrire au nom d'une pharmacie : vérification humaine avant activation
  const activer = (p) => {
    const ok = window.confirm(`Activer « ${p.nom} » ?\n\nAvant d’activer, appelez la pharmacie au ${p.telephone || 'numéro connu'} pour confirmer que cette demande vient bien d’elle (et non d’un imposteur).`)
    if (ok) return executer(p, () => activerPharmacie(p.id), `${p.nom} est activée : elle peut se connecter à Bikis Pro.`)
  }
  const reactiver = (p) => executer(p, () => reactiverPharmacie(p.id), `${p.nom} est réactivée.`)

  function ouvrirSuspension(p) { fenetre.value = p; motif.value = '' }
  async function confirmerSuspension() {
    const p = fenetre.value
    if (motif.value.trim().length < 3) { erreur.value = 'Indiquez un motif (3 caractères minimum).'; return }
    const refus = p.statut === 'en_attente'
    const ok = await executer(p, () => suspendrePharmacie(p.id, motif.value.trim()), refus ? `Demande de ${p.nom} refusée.` : `${p.nom} est suspendue : ses comptes sont déconnectés.`)
    if (ok) fenetre.value = null
  }

  return { enCours, erreur, message, fenetre, motif, activer, reactiver, ouvrirSuspension, confirmerSuspension }
}
