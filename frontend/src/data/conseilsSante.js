/**
 * Astuces Bikis : conseils santé GÉNÉRAUX (pas de doses, pas de diagnostic).
 * Plus tard, cette liste pourra venir de l'API (gérée depuis un back-office).
 * Chaque conseil renvoie vers un professionnel en cas de doute.
 */
export const conseilsSante = [
  { id: 'antibiotique', titre: 'Antibiotiques', texte: 'Prenez votre traitement jusqu’au bout, même si vous vous sentez mieux. L’arrêter trop tôt peut rendre les microbes résistants.' },
  { id: 'moustiquaire', titre: 'Paludisme', texte: 'Dormez sous une moustiquaire imprégnée, surtout les enfants et les femmes enceintes. En cas de fièvre, consultez rapidement.' },
  { id: 'peremption', titre: 'Date de péremption', texte: 'Vérifiez la date sur la boîte avant de prendre un médicament. Rapportez les médicaments périmés à la pharmacie.' },
  { id: 'conservation', titre: 'Bien conserver', texte: 'Gardez vos médicaments à l’abri de la chaleur, de l’humidité et hors de portée des enfants.' },
  { id: 'partage', titre: 'Chacun son traitement', texte: 'Ne donnez pas vos médicaments à quelqu’un d’autre, même si les symptômes se ressemblent.' },
  { id: 'hydratation', titre: 'Hydratation', texte: 'Buvez de l’eau potable régulièrement, surtout en cas de chaleur, de fièvre ou de diarrhée.' },
  { id: 'diarrhee-enfant', titre: 'Diarrhée chez l’enfant', texte: 'Donnez-lui à boire souvent. Les sels de réhydratation orale aident ; consultez si l’enfant est très fatigué ou ne boit plus.' },
  { id: 'ordonnance', titre: 'Votre ordonnance', texte: 'Gardez vos ordonnances : elles aident le pharmacien et le médecin à suivre votre traitement.' },
  { id: 'automedication', titre: 'Automédication', texte: 'Demandez conseil à votre pharmacien avant de prendre un médicament sans ordonnance, surtout si vous en prenez déjà d’autres.' },
  { id: 'mains', titre: 'Hygiène des mains', texte: 'Lavez-vous les mains à l’eau et au savon avant de manger et après être allé aux toilettes.' },
]

/** Conseil du jour : change chaque jour, identique pour tout le monde le même jour */
export function conseilDuJour(date = new Date()) {
  const debutAnnee = new Date(date.getFullYear(), 0, 0)
  const jourDeLAnnee = Math.floor((date - debutAnnee) / 86400000)
  return conseilsSante[jourDeLAnnee % conseilsSante.length]
}
