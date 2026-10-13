import { ref } from 'vue'
import { medicamentsMock, ordonnancesMock } from '../mocks/pharmacyDetailMock'
import { useOrdonnanceStore } from '../stores/ordonnanceStore'

const ordonnances = ref(ordonnancesMock)

export async function getOrdonnanceParId(id) {
  await Promise.resolve()
  return ordonnances.value.find((ordonnance) => ordonnance.id === id) ?? null
}

export async function getOrdonnances() {
  await Promise.resolve()
  return ordonnances.value
}

export async function supprimerOrdonnance(id) {
  const index = ordonnances.value.findIndex((ordonnance) => ordonnance.id === id)
  if (index < 0) return false
  ordonnances.value.splice(index, 1)
  return true
}

export async function relancerRecherche(id) {
  const ordonnance = await getOrdonnanceParId(id)
  if (!ordonnance) return null

  const store = useOrdonnanceStore()
  store.medicines = ordonnance.medicaments.map((medicine, index) => {
    const normalizedName = medicine.nom.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr')
    const match = medicamentsMock.find((item) => normalizedName.includes(item.nom.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr')))
    return {
      id: match?.id ?? `ordonnance-${id}-${index}`,
      name: medicine.nom,
      dosage: medicine.dosage,
      quantity: medicine.quantite,
    }
  })
  store.selectedSearchMedicineId = null

  return { query: ordonnance.medicaments[0]?.nom ?? '' }
}