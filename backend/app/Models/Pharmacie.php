<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacie extends Model
{
    protected $table = 'pharmacies';

    protected $fillable = [
        'slug', 'nom', 'telephone', 'adresse', 'quartier', 'repere',
        'latitude', 'longitude', 'heure_ouverture', 'heure_fermeture',
        'est_de_garde', 'actif',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'est_de_garde' => 'boolean',
        'actif' => 'boolean',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Ouverte maintenant ? (de garde = toujours ouverte)
     * Gère aussi les horaires qui passent minuit (ex : 20h -> 08h).
     */
    public function estOuverte(): bool
    {
        if ($this->est_de_garde) {
            return true;
        }
        if (! $this->heure_ouverture || ! $this->heure_fermeture) {
            return false;
        }

        $maintenant = now()->format('H:i:s');
        $ouverture = $this->heure_ouverture;
        $fermeture = $this->heure_fermeture;

        return $ouverture <= $fermeture
            ? $maintenant >= $ouverture && $maintenant < $fermeture
            : $maintenant >= $ouverture || $maintenant < $fermeture;
    }

    /**
     * Distance en km jusqu'à un point GPS (formule de Haversine).
     */
    public function distanceKm(?float $lat, ?float $lng): ?float
    {
        if ($lat === null || $lng === null || $this->latitude === null || $this->longitude === null) {
            return null;
        }

        $rayonTerre = 6371;
        $dLat = deg2rad($this->latitude - $lat);
        $dLng = deg2rad($this->longitude - $lng);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($this->latitude)) * sin($dLng / 2) ** 2;

        return round($rayonTerre * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }
}
