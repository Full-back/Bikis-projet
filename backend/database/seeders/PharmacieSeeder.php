<?php

namespace Database\Seeders;

use App\Models\Medicament;
use App\Models\Pharmacie;
use App\Models\Stock;
use Illuminate\Database\Seeder;

class PharmacieSeeder extends Seeder
{
    public function run(): void
    {
        // Mêmes données que frontend/src/mocks/pharmacyDetailMock.js
        // Stocks : [slug du médicament, prix en FCFA, statut]
        $pharmacies = [
            ['slug' => 'jagger', 'nom' => 'Pharmacie Jagger', 'telephone' => '+24206000001', 'adresse' => '12 avenue de la Paix', 'quartier' => 'Centre-ville', 'repere' => 'Près du marché central', 'latitude' => -4.2581, 'longitude' => 15.2514, 'heure_ouverture' => '08:00', 'heure_fermeture' => '20:00', 'est_de_garde' => true,
                'stocks' => [['amoxicilline', 2750, 'ok'], ['paracetamol', 1200, 'ok'], ['vitamine-c', 1800, 'ok'], ['ibuprofene', 2100, 'ok'], ['amoxicilline-generique', 2200, 'ok'], ['paracetamol-generique', 800, 'ok'], ['vitamine-c-generique', 900, 'ok'], ['ibuprofene-generique', 1200, 'ok'], ['sels-rehydratation', 950, 'ok'], ['antipaludique', 4200, 'ok']]],
            ['slug' => 'marvray', 'nom' => 'Pharmacie Marvray', 'telephone' => '+24206000002', 'adresse' => 'Avenue principale', 'quartier' => 'Centre-ville', 'repere' => 'À proximité du grand carrefour du quartier', 'latitude' => -4.2748, 'longitude' => 15.2312, 'heure_ouverture' => '08:00', 'heure_fermeture' => '21:00', 'est_de_garde' => false,
                'stocks' => [['amoxicilline', 2900, 'limite'], ['paracetamol', 1250, 'rupture'], ['vitamine-c', 1900, 'ok'], ['ibuprofene', 2250, 'rupture'], ['sels-rehydratation', 1000, 'ok'], ['antipaludique', 4400, 'limite']]],
            ['slug' => 'btm', 'nom' => 'Pharmacie BTM', 'telephone' => '+24206000003', 'adresse' => 'Avenue principale', 'quartier' => 'Centre-ville', 'repere' => 'À proximité du grand carrefour du quartier', 'latitude' => -4.2472, 'longitude' => 15.2261, 'heure_ouverture' => '08:00', 'heure_fermeture' => '20:00', 'est_de_garde' => false,
                'stocks' => [['amoxicilline', 2700, 'ok'], ['paracetamol', 1100, 'ok'], ['vitamine-c', 1750, 'ok'], ['ibuprofene', 2050, 'ok'], ['sels-rehydratation', 900, 'limite'], ['antipaludique', 4100, 'ok']]],
            ['slug' => 'mavre', 'nom' => 'Pharmacie Mavré', 'telephone' => '+24206000004', 'adresse' => 'Avenue principale', 'quartier' => 'Centre-ville', 'repere' => 'À proximité du grand carrefour du quartier', 'latitude' => -4.2651, 'longitude' => 15.2381, 'heure_ouverture' => '08:00', 'heure_fermeture' => '19:00', 'est_de_garde' => false,
                'stocks' => [['amoxicilline', 2600, 'ok'], ['paracetamol', 1050, 'limite'], ['vitamine-c', 1600, 'ok'], ['ibuprofene', 1950, 'ok'], ['sels-rehydratation', 850, 'ok'], ['antipaludique', 4300, 'ok']]],
            ['slug' => 'talangai', 'nom' => 'Pharmacie Talangaï', 'telephone' => '+24206000005', 'adresse' => 'Avenue principale', 'quartier' => 'Talangaï', 'repere' => 'À proximité du grand carrefour du quartier', 'latitude' => -4.1951, 'longitude' => 15.2812, 'heure_ouverture' => '08:00', 'heure_fermeture' => '20:00', 'est_de_garde' => false,
                'stocks' => [['amoxicilline', 2800, 'ok'], ['paracetamol', 1150, 'ok'], ['vitamine-c', 1700, 'limite'], ['ibuprofene', 2300, 'ok'], ['sels-rehydratation', 1100, 'ok'], ['antipaludique', 4500, 'limite']]],
            ['slug' => 'poto-poto', 'nom' => 'Pharmacie Poto-Poto', 'telephone' => '+24206000006', 'adresse' => 'Avenue principale', 'quartier' => 'Poto-Poto', 'repere' => 'À proximité du grand carrefour du quartier', 'latitude' => -4.2593, 'longitude' => 15.2635, 'heure_ouverture' => '07:00', 'heure_fermeture' => '22:00', 'est_de_garde' => false,
                'stocks' => [['amoxicilline', 2550, 'limite'], ['paracetamol', 990, 'ok'], ['vitamine-c', 1550, 'rupture'], ['ibuprofene', 1850, 'ok'], ['sels-rehydratation', 800, 'ok'], ['antipaludique', 4000, 'ok']]],
        ];

        // Quantité fictive selon le statut (en attendant le dashboard pharmacie)
        $quantiteParStatut = ['ok' => 50, 'limite' => 5, 'rupture' => 0];
        $medicamentIds = Medicament::pluck('id', 'slug'); // ['paracetamol' => 1, ...]

        foreach ($pharmacies as $data) {
            $pharmacie = Pharmacie::updateOrCreate(
                ['slug' => $data['slug']],
                collect($data)->except('stocks')->all()
            );

            foreach ($data['stocks'] as [$slug, $prix, $statut]) {
                Stock::updateOrCreate(
                    ['pharmacie_id' => $pharmacie->id, 'medicament_id' => $medicamentIds[$slug]],
                    ['prix_unitaire' => $prix, 'statut' => $statut, 'quantite' => $quantiteParStatut[$statut]]
                );
            }
        }
    }
}
