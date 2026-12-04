import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { formatFcfa } from '../utils/formatFcfa'
import { getPharmacie } from '../services/pharmacieService'

/**
 * Panier "ordonnance" en cours : médicaments à réserver + pharmacies chargées depuis l'API.
 * Démarre vide ; rempli par le scan, une recherche ou une ordonnance de l'historique.
 */
export const useOrdonnanceStore = defineStore('ordonnance', () => {
  const medicines = ref([])
  const pharmacies = ref([])
  // Ordonnance enregistrée d'où vient ce panier (liée à la réservation), ou null
  const ordonnanceId = ref(null)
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

  /**
   * Charge une pharmacie depuis l'API et la met dans la liste
   * (remplace la version fictive si elle existe déjà).
   * Renvoie la pharmacie, ou null si elle est introuvable.
   */
  async function chargerPharmacie(slug, position = null) {
    const pharmacie = await getPharmacie(slug, position)
    if (!pharmacie) return null

    const index = pharmacies.value.findIndex((item) => item.id === pharmacie.id)
    if (index === -1) pharmacies.value.push(pharmacie)
    else pharmacies.value[index] = pharmacie
    return pharmacie
  }

  return {
    chargerPharmacie,
    medicines,
    ordonnanceId,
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