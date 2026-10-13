import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { ordonnanceMock, pharmaciesMock } from '../mocks/pharmacyDetailMock'
import { formatFcfa } from '../utils/formatFcfa'

export const useOrdonnanceStore = defineStore('ordonnance', () => {
  const medicines = ref(ordonnanceMock.map((medicine) => ({ ...medicine })))
  const pharmacies = ref(pharmaciesMock.map((pharmacy) => ({
    ...pharmacy,
    medicines: pharmacy.medicines.map((medicine) => ({ ...medicine })),
  })))
  const selectedPharmacyId = ref(null)
  const selectedSearchMedicineId = ref(null)

  const selectedPharmacy = computed(() => pharmacies.value.find((pharmacy) => pharmacy.id === selectedPharmacyId.value) ?? null)
  const ordonnanceMedicinesForPharmacy = computed(() => {
    if (!selectedPharmacy.value) return []
    return medicines.value.map((prescriptionMedicine) => {
      const pharmacyMedicine = selectedPharmacy.value.medicines.find((medicine) => medicine.id === prescriptionMedicine.id)
      return { ...prescriptionMedicine, ...pharmacyMedicine, quantity: prescriptionMedicine.quantity, stock: pharmacyMedicine?.stock ?? 'rupture' }
    })
  })
  const medicinesForSelectedPharmacy = computed(() => {
    if (!selectedSearchMedicineId.value) return ordonnanceMedicinesForPharmacy.value
    const pharmacyMedicine = selectedPharmacy.value?.medicines.find((medicine) => medicine.id === selectedSearchMedicineId.value)
    return pharmacyMedicine ? [{ ...pharmacyMedicine, quantity: 1 }] : []
  })
  const availableMedicines = computed(() => medicinesForSelectedPharmacy.value.filter((medicine) => medicine.stock !== 'rupture'))
  const availableCount = computed(() => availableMedicines.value.length)
  const totalCount = computed(() => selectedSearchMedicineId.value ? 1 : medicines.value.length)
  const totalPrice = computed(() => availableMedicines.value.reduce((total, medicine) => total + medicine.prixUnitaire * medicine.quantity, 0))
  const formattedTotalPrice = computed(() => formatFcfa(totalPrice.value))
  const summaryTone = computed(() => {
    if (availableCount.value === 0) return 'availability-summary--none'
    if (availableCount.value === totalCount.value) return 'availability-summary--complete'
    return 'availability-summary--partial'
  })

  return {
    medicines,
    pharmacies,
    selectedPharmacyId,
    selectedSearchMedicineId,
    selectedPharmacy,
    medicinesForSelectedPharmacy,
    availableMedicines,
    availableCount,
    totalCount,
    totalPrice,
    formattedTotalPrice,
    summaryTone,
  }
})