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
    // "statut", "motif_suspension", "validee_le" : modifiés seulement par l'administrateur (changerStatut)

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'est_de_garde' => 'boolean',
        'actif' => 'boolean',
        'validee_le' => 'datetime',
    ];

    public const STATUTS = ['en_attente' => 'En attente de validation', 'active' => 'Active', 'suspendue' => 'Suspendue'];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function comptes(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Change le statut (admin). "actif" suit toujours le statut :
     * seule une pharmacie "active" apparaît aux clients.
     */
    public function changerStatut(string $statut, ?string $motif = null): void
    {
        $this->statut = $statut;
        $this->actif = $statut === 'active';
        $this->motif_suspension = $statut === 'suspendue' ? $motif : null;
        if ($statut === 'active' && ! $this->validee_le) {
            $this->validee_le = now();
        }
        $this->save();

        // Suspendue : ses comptes sont déconnectés immédiatement
        if ($statut === 'suspendue') {
            $this->comptes->each->deconnecterPartout();
        }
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
