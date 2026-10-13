import { medicamentsMock, pharmaciesMock } from '../mocks/pharmacyDetailMock'

function normalize(value) {
  return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr').trim()
}

export async function getPharmaciesParMedicament(query) {
  await new Promise((resolve) => window.setTimeout(resolve, 500))
  if (normalize(query) === 'erreur') throw new Error('La recherche est temporairement indisponible.')

  const normalizedQuery = normalize(query)
  const matchingMedicines = medicamentsMock.filter((medicine) => [`${medicine.nom} ${medicine.dosage}`, medicine.nom, medicine.dci, medicine.code, medicine.id, ...medicine.alternatives]
    .some((candidate) => normalize(candidate).includes(normalizedQuery)))

  const pharmacies = matchingMedicines.flatMap((medicine) => pharmaciesMock
    .map((pharmacy) => {
      const stock = pharmacy.medicines.find((item) => item.id === medicine.id)
      if (!stock || stock.stock === 'rupture') return null
      return {
        id: pharmacy.id,
        name: pharmacy.name,
        status: pharmacy.status,
        closingTime: pharmacy.closingTime,
        distanceKm: pharmacy.distanceKm,
        telephone: pharmacy.telephone,
        medicineId: medicine.id,
        medicineName: medicine.nom,
        dosage: medicine.dosage,
        stock: stock.stock,
        prixUnitaire: stock.prixUnitaire,
      }
    })
    .filter(Boolean))

  return {
    medicines: matchingMedicines,
    pharmacies,
    alternatives: [...new Set(matchingMedicines.flatMap((medicine) => medicine.alternatives.map((alternativeId) => medicamentsMock.find((item) => item.id === alternativeId)?.nom).filter(Boolean)))],
  }
}