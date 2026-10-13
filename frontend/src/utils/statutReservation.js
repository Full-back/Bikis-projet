const statusDefinitions = {
  attente: { label: 'En attente', tone: 'pending', help: 'La demande attend la réponse de la pharmacie.' },
  acceptee: { label: 'Acceptée', tone: 'accepted', help: 'La pharmacie a accepté la réservation.' },
  prete: { label: 'Prête à récupérer', tone: 'ready', help: 'La réservation vous attend à la pharmacie.' },
  recuperee: { label: 'Récupérée', tone: 'collected', help: 'Cette réservation a été récupérée.' },
  annulee: { label: 'Annulée', tone: 'inactive', help: 'Cette réservation a été annulée.' },
  refusee: { label: 'Refusée', tone: 'inactive', help: 'La pharmacie n’a pas pu accepter cette réservation.' },
  expiree: { label: 'Expirée', tone: 'inactive', help: 'Le délai de retrait est dépassé.' },
}

export function statutReservation(reservation) {
  return statusDefinitions[reservation?.statut] ?? statusDefinitions.attente
}
