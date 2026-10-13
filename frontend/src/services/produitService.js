import { medicamentsMock, pharmaciesMock } from '../mocks/pharmacyDetailMock'

function resolveMedicine(code) {
  return medicamentsMock.find((medicine) => medicine.code === String(code) || medicine.id === String(code)) ?? null
}

export async function getFicheMedicament(code) {
  await new Promise((resolve) => window.setTimeout(resolve, 400))
  if (String(code) === 'erreur') throw new Error('La fiche du médicament est temporairement indisponible.')
  return resolveMedicine(code)
}

export async function getDisponibilite(code) {
  const medicine = resolveMedicine(code)
  if (!medicine) return []

  return pharmaciesMock.flatMap((pharmacy) => {
    const stock = pharmacy.medicines.find((item) => item.id === medicine.id)
    if (!stock || stock.stock === 'rupture') return []
    return [{
      id: pharmacy.id,
      name: pharmacy.nom,
      status: pharmacy.statut,
      closingTime: pharmacy.fermeture,
      distanceKm: pharmacy.distanceKm,
      telephone: pharmacy.telephone,
      stock: stock.stock,
      prixUnitaire: stock.prixUnitaire,
    }]
  })
}

export async function getAlternatives(code) {
  const medicine = resolveMedicine(code)
  if (!medicine) return []

  return medicine.alternatives.map((alternativeId) => {
    const alternative = medicamentsMock.find((item) => item.id === alternativeId)
    if (!alternative) return null
    const availability = pharmaciesMock.flatMap((pharmacy) => {
      const stock = pharmacy.medicines.find((item) => item.id === alternative.id)
      return stock && stock.stock !== 'rupture' ? [stock.prixUnitaire] : []
    })
    return {
      ...alternative,
      typeAlternative: alternative.dci === medicine.dci ? 'Même principe actif' : 'Générique',
      prixMinimum: availability.length ? Math.min(...availability) : null,
    }
  }).filter(Boolean)
}

export const getProduitParCode = getFicheMedicament

export function getCodesDemonstration() {
  return medicamentsMock.slice(0, 5).map((medicine) => ({
    code: medicine.code,
    name: medicine.nom,
  }))
}
