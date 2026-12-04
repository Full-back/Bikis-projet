<?php

namespace Database\Seeders;

use App\Models\Medicament;
use App\Models\MedicamentAlias;
use Illuminate\Database\Seeder;

class MedicamentSeeder extends Seeder
{
    public function run(): void
    {
        // Mêmes données que frontend/src/mocks/produitsMock.js
        $medicaments = [
            ['slug' => 'paracetamol', 'code_barre' => '3400930000010', 'nom' => 'Doliprane', 'dci' => 'Paracétamol', 'dosage' => '500 mg', 'forme' => 'Comprimé', 'conditionnement' => 'Boîte de 16 comprimés', 'laboratoire' => 'Opella Healthcare', 'ordonnance_requise' => false,
                'alias' => ['Doliprane', 'Paracétamol', 'Paracetamol 500', 'PCM'], 'alternatives' => ['paracetamol-generique']],
            ['slug' => 'amoxicilline', 'code_barre' => '3400930000027', 'nom' => 'Amoxicilline Biogaran', 'dci' => 'Amoxicilline', 'dosage' => '500 mg', 'forme' => 'Gélule', 'conditionnement' => 'Boîte de 12 gélules', 'laboratoire' => 'Biogaran', 'ordonnance_requise' => true,
                'alias' => ['Amoxicilline', 'Amoxicilline Biogaran', 'Amoxi', 'Clamoxyl'], 'alternatives' => ['amoxicilline-generique']],
            ['slug' => 'ibuprofene', 'code_barre' => '3400930000034', 'nom' => 'Ibuprofène', 'dci' => 'Ibuprofène', 'dosage' => '200 mg', 'forme' => 'Comprimé pelliculé', 'conditionnement' => 'Boîte de 20 comprimés', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['Ibuprofène', 'Ibuprofene', 'Advil', 'Nurofen'], 'alternatives' => ['ibuprofene-generique']],
            ['slug' => 'vitamine-c', 'code_barre' => '3400930000096', 'nom' => 'Vitamine C', 'dci' => 'Acide ascorbique', 'dosage' => '500 mg', 'forme' => 'Comprimé', 'conditionnement' => 'Boîte de 20 comprimés', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['Vitamine C', 'Vit C', 'Acide ascorbique'], 'alternatives' => ['vitamine-c-generique']],
            ['slug' => 'sels-rehydratation', 'code_barre' => '3400930000102', 'nom' => 'Solution de réhydratation orale', 'dci' => 'Sels de réhydratation orale', 'dosage' => 'Voir la notice', 'forme' => 'Poudre pour solution buvable', 'conditionnement' => 'Sachets à diluer selon la notice', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['SRO', 'Sels de réhydratation orale', 'Réhydratation orale'], 'alternatives' => []],
            ['slug' => 'antipaludique', 'code_barre' => '3400930000119', 'nom' => 'Artéméther-luméfantrine', 'dci' => 'Artéméther / luméfantrine', 'dosage' => '20 mg / 120 mg', 'forme' => 'Comprimé', 'conditionnement' => 'Boîte selon la présentation', 'laboratoire' => 'Voir l’emballage', 'ordonnance_requise' => true,
                'alias' => ['Artéméther-luméfantrine', 'Arthemether', 'Coartem', 'Antipaludique'], 'alternatives' => []],
            ['slug' => 'paracetamol-generique', 'code_barre' => '3400930000058', 'nom' => 'Paracétamol générique', 'dci' => 'Paracétamol', 'dosage' => '500 mg', 'forme' => 'Comprimé', 'conditionnement' => 'Boîte de 16 comprimés', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['Paracétamol générique'], 'alternatives' => ['paracetamol']],
            ['slug' => 'amoxicilline-generique', 'code_barre' => '3400930000065', 'nom' => 'Amoxicilline générique', 'dci' => 'Amoxicilline', 'dosage' => '500 mg', 'forme' => 'Gélule', 'conditionnement' => 'Boîte selon prescription', 'laboratoire' => 'Générique', 'ordonnance_requise' => true,
                'alias' => ['Amoxicilline générique'], 'alternatives' => ['amoxicilline']],
            ['slug' => 'vitamine-c-generique', 'code_barre' => '3400930000072', 'nom' => 'Vitamine C générique', 'dci' => 'Acide ascorbique', 'dosage' => '500 mg', 'forme' => 'Comprimé', 'conditionnement' => 'Boîte de 20 comprimés', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['Vitamine C générique'], 'alternatives' => ['vitamine-c']],
            ['slug' => 'ibuprofene-generique', 'code_barre' => '3400930000089', 'nom' => 'Ibuprofène générique', 'dci' => 'Ibuprofène', 'dosage' => '200 mg', 'forme' => 'Comprimé pelliculé', 'conditionnement' => 'Boîte selon présentation', 'laboratoire' => 'Générique', 'ordonnance_requise' => false,
                'alias' => ['Ibuprofène générique'], 'alternatives' => ['ibuprofene']],
        ];

        // 1) Créer / mettre à jour les médicaments et leurs alias
        foreach ($medicaments as $data) {
            $medicament = Medicament::updateOrCreate(
                ['slug' => $data['slug']],
                collect($data)->except(['alias', 'alternatives'])->all()
            );

            foreach ($data['alias'] as $alias) {
                MedicamentAlias::updateOrCreate(
                    ['medicament_id' => $medicament->id, 'alias_normalise' => Medicament::normaliser($alias)],
                    ['alias' => $alias]
                );
            }
        }

        // 2) Lier les alternatives (une fois que tous les médicaments existent)
        foreach ($medicaments as $data) {
            $ids = Medicament::whereIn('slug', $data['alternatives'])->pluck('id');
            Medicament::where('slug', $data['slug'])->first()->alternatives()->sync($ids);
        }
    }
}
