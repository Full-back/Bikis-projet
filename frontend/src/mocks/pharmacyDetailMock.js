export const ordonnanceMock = [
  { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 2 },
  { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1 },
  { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1 },
]

import { produitsParCode } from '../data/noticesMedicaments'

export const medicamentsMock = Object.values(produitsParCode).map((product) => ({
  ...product,
  nom: product.nomCommercial,
  dci: product.dci,
  alternatives: product.alternatives,
}))

export const pharmaciesMock = [
  {
    id: 'jagger',
    name: 'Pharmacie Jagger',
    status: 'ouverte',
    closingTime: '20h',
    openingTime: '08h',
    distanceKm: 1.2,
    telephone: '+24206000001',
    latitude: -4.2581,
    longitude: 15.2514,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 2, prixUnitaire: 2750, stock: 'ok' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 1200, stock: 'ok' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1800, stock: 'ok' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 2100, stock: 'ok' },
      { id: 'amoxicilline-generique', name: 'Amoxicilline générique', dosage: '500 mg', quantity: 1, prixUnitaire: 2200, stock: 'ok' },
      { id: 'paracetamol-generique', name: 'Paracétamol générique', dosage: '500 mg', quantity: 1, prixUnitaire: 800, stock: 'ok' },
      { id: 'vitamine-c-generique', name: 'Vitamine C générique', dosage: '500 mg', quantity: 1, prixUnitaire: 900, stock: 'ok' },
      { id: 'ibuprofene-generique', name: 'Ibuprofène générique', dosage: '400 mg', quantity: 1, prixUnitaire: 1200, stock: 'ok' },
    ],
  },
  {
    id: 'marvray',
    name: 'Pharmacie Marvray',
    status: 'ouverte',
    closingTime: '21h',
    openingTime: '08h',
    distanceKm: 2.4,
    telephone: '+24206000002',
    latitude: -4.2748,
    longitude: 15.2312,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 2, prixUnitaire: 2900, stock: 'limite' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 1250, stock: 'rupture', alternative: 'Paracétamol générique 1 g' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1900, stock: 'ok' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 2250, stock: 'rupture' },
    ],
  },
  {
    id: 'btm',
    name: 'Pharmacie BTM',
    status: 'fermée',
    closingTime: '20h',
    openingTime: '08h',
    distanceKm: 3.1,
    telephone: '+24206000003',
    latitude: -4.2472,
    longitude: 15.2261,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 2, prixUnitaire: 2700, stock: 'ok' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 1100, stock: 'ok' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1750, stock: 'ok' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 2050, stock: 'ok' },
    ],
  },
  {
    id: 'mavre', name: 'Pharmacie Mavré', status: 'ouverte', closingTime: '19h', openingTime: '08h', distanceKm: 1.8, telephone: '+24206000004', latitude: -4.2651, longitude: 15.2381,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 1, prixUnitaire: 2600, stock: 'ok' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 1050, stock: 'limite' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1600, stock: 'ok' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 1950, stock: 'ok' },
    ],
  },
  {
    id: 'talangai', name: 'Pharmacie Talangaï', status: 'fermée', closingTime: '20h', openingTime: '08h', distanceKm: 4.7, telephone: '+24206000005', latitude: -4.1951, longitude: 15.2812,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 1, prixUnitaire: 2800, stock: 'ok' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 1150, stock: 'ok' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1700, stock: 'limite' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 2300, stock: 'ok' },
    ],
  },
  {
    id: 'poto-poto', name: 'Pharmacie Poto-Poto', status: 'ouverte', closingTime: '22h', openingTime: '07h', distanceKm: 2.9, telephone: '+24206000006', latitude: -4.2593, longitude: 15.2635,
    medicines: [
      { id: 'amoxicilline', name: 'Amoxicilline', dosage: '500 mg', quantity: 1, prixUnitaire: 2550, stock: 'limite' },
      { id: 'paracetamol', name: 'Paracétamol', dosage: '1 g', quantity: 1, prixUnitaire: 990, stock: 'ok' },
      { id: 'vitamine-c', name: 'Vitamine C', dosage: '500 mg', quantity: 1, prixUnitaire: 1550, stock: 'rupture' },
      { id: 'ibuprofene', name: 'Ibuprofène', dosage: '400 mg', quantity: 1, prixUnitaire: 1850, stock: 'ok' },
    ],
  },
]

const supplementalStockMock = {
  jagger: { 'sels-rehydratation': [950, 'ok'], antipaludique: [4200, 'ok'] },
  marvray: { 'sels-rehydratation': [1000, 'ok'], antipaludique: [4400, 'limite'] },
  btm: { 'sels-rehydratation': [900, 'limite'], antipaludique: [4100, 'ok'] },
  mavre: { 'sels-rehydratation': [850, 'ok'], antipaludique: [4300, 'ok'] },
  talangai: { 'sels-rehydratation': [1100, 'ok'], antipaludique: [4500, 'limite'] },
  'poto-poto': { 'sels-rehydratation': [800, 'ok'], antipaludique: [4000, 'ok'] },
}

for (const pharmacy of pharmaciesMock) {
  const supplementalStock = supplementalStockMock[pharmacy.id]
  for (const [medicineId, [prixUnitaire, stock]] of Object.entries(supplementalStock)) {
    const medicine = medicamentsMock.find((item) => item.id === medicineId)
    pharmacy.medicines.push({
      id: medicineId,
      name: medicine.nom,
      dosage: medicine.dosage,
      quantity: 1,
      prixUnitaire,
      stock,
    })
  }
}

for (const pharmacy of pharmaciesMock) {
  pharmacy.nom = pharmacy.name
  pharmacy.statut = pharmacy.status
  pharmacy.fermeture = pharmacy.closingTime
  pharmacy.address = pharmacy.id === 'jagger' ? '12 avenue de la Paix' : `Avenue principale, ${pharmacy.name}`
  pharmacy.quartier = pharmacy.id === 'poto-poto' ? 'Poto-Poto' : pharmacy.id === 'talangai' ? 'Talangaï' : 'Centre-ville'
  pharmacy.repere = pharmacy.id === 'jagger' ? 'Près du marché central' : 'À proximité du grand carrefour du quartier'
  pharmacy.hoursToday = `${pharmacy.openingTime} - ${pharmacy.closingTime}`
  for (const medicine of pharmacy.medicines) {
    medicine.nom = medicine.name
    medicine.quantite = medicine.quantity
  }
}

function dateOffset(days, hours = 10) {
  const date = new Date()
  date.setDate(date.getDate() - days)
  date.setHours(hours, 0, 0, 0)
  return date.toISOString()
}

function reservationMock({ id, pharmacieId, statut, jours, heure, ordonnanceId, motifRefus }) {
  const pharmacy = pharmaciesMock.find((item) => item.id === pharmacieId)
  const medicines = pharmacy.medicines.filter((medicine) => medicine.stock !== 'rupture').slice(0, id === 'reservation-103' ? 1 : 2).map((medicine) => ({
    nom: medicine.name,
    dosage: medicine.dosage,
    quantite: 1,
    prixUnitaire: medicine.prixUnitaire,
  }))
  const creeLe = dateOffset(jours, heure)
  const etapes = [{ statut: 'attente', date: creeLe }]

  if (['acceptee', 'prete', 'recuperee'].includes(statut)) etapes.push({ statut: 'acceptee', date: dateOffset(Math.max(jours - 1, 0), heure + 1) })
  if (['prete', 'recuperee'].includes(statut)) etapes.push({ statut: 'prete', date: dateOffset(Math.max(jours - 1, 0), heure + 2) })
  if (statut === 'recuperee') etapes.push({ statut: 'recuperee', date: dateOffset(Math.max(jours - 1, 0), heure + 4) })
  if (['annulee', 'refusee', 'expiree'].includes(statut)) etapes.push({ statut, date: dateOffset(Math.max(jours - 1, 0), heure + 1) })

  return {
    id,
    pharmacieId,
    ordonnanceId,
    medicaments: medicines,
    total: medicines.reduce((sum, medicine) => sum + medicine.prixUnitaire * medicine.quantite, 0),
    statut,
    historique: etapes,
    codeRetrait: id.slice(-3).padStart(6, '4').toUpperCase(),
    delaiRetrait: new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString(),
    motifRefus,
    creeLe,
  }
}

export const reservationsMock = [
  reservationMock({ id: 'reservation-101', pharmacieId: 'jagger', statut: 'prete', jours: 0, heure: 9, ordonnanceId: 'ordonnance-1' }),
  reservationMock({ id: 'reservation-102', pharmacieId: 'mavre', statut: 'prete', jours: 0, heure: 8, ordonnanceId: 'ordonnance-1' }),
  reservationMock({ id: 'reservation-103', pharmacieId: 'btm', statut: 'attente', jours: 0, heure: 7, ordonnanceId: 'ordonnance-2' }),
  reservationMock({ id: 'reservation-104', pharmacieId: 'marvray', statut: 'acceptee', jours: 1, heure: 14 }),
  reservationMock({ id: 'reservation-105', pharmacieId: 'poto-poto', statut: 'recuperee', jours: 3, heure: 12 }),
  reservationMock({ id: 'reservation-106', pharmacieId: 'talangai', statut: 'annulee', jours: 5, heure: 11 }),
  reservationMock({ id: 'reservation-107', pharmacieId: 'marvray', statut: 'refusee', jours: 7, heure: 10, motifRefus: 'Produit en rupture' }),
  reservationMock({ id: 'reservation-108', pharmacieId: 'jagger', statut: 'expiree', jours: 10, heure: 9 }),
]

function ordonnanceDateOffset(days) {
  const date = new Date()
  date.setDate(date.getDate() - days)
  date.setHours(9, 0, 0, 0)
  return date.toISOString()
}

export const ordonnancesMock = [
  {
    id: 'ordonnance-1', creeLe: ordonnanceDateOffset(2), medecin: 'Dr. Jean Dupont', statut: 'en_cours', imageUrl: '/images/ordonnance-demo.svg',
    medicaments: [
      { nom: 'Amoxicilline', dosage: '500 mg', quantite: 2, posologie: '1 gélule matin et soir, 5 jours' },
      { nom: 'Paracétamol', dosage: '1 g', quantite: 1, posologie: '1 comprimé si douleur, 3 jours' },
      { nom: 'Vitamine C', dosage: '500 mg', quantite: 1, posologie: '1 comprimé le matin, 7 jours' },
    ],
    reservationsIds: ['reservation-101', 'reservation-102'],
  },
  {
    id: 'ordonnance-2', creeLe: ordonnanceDateOffset(18), medecin: 'Dr. Amina Loemba', statut: 'terminee',
    medicaments: [
      { nom: 'Ibuprofène', dosage: '200 mg', quantite: 1, posologie: '1 comprimé matin et soir, 3 jours' },
      { nom: 'Vitamine C', dosage: '500 mg', quantite: 1, posologie: '1 comprimé le matin, 5 jours' },
    ],
    reservationsIds: ['reservation-103'],
  },
  {
    id: 'ordonnance-3', creeLe: ordonnanceDateOffset(6), medecin: 'Dr. Mireille Okemba', statut: 'en_cours', imageUrl: null,
    medicaments: [{ nom: 'Amoxicilline à libération prolongée pour infection respiratoire', dosage: '875 mg', quantite: 2, posologie: '1 comprimé matin et soir, 7 jours' }],
    reservationsIds: [],
  },
  {
    id: 'ordonnance-4', creeLe: ordonnanceDateOffset(11), medecin: 'Dr. Pascal Ngoma', statut: 'en_cours',
    medicaments: [{ nom: 'Sels de réhydratation', dosage: 'sachet', quantite: 4, posologie: '1 sachet après chaque selle, 2 jours' }],
    reservationsIds: [],
  },
]