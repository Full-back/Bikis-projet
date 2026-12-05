<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacie extends Model
{
    protected $table = 'pharmacies';

    protected $fillable = [
        'slug', 'nom', 'telephone', 'adresse', 'quartier', 'repere',
        'latitude', 'longitude', 'heure_ouverture', 'heure_fermeture', 'horaires',
        'est_de_garde', 'actif',
    ];
    // "statut", "motif_suspension", "validee_le" : modifiés seulement par l'administrateur (changerStatut)

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'est_de_garde' => 'boolean',
        'actif' => 'boolean',
        'validee_le' => 'datetime',
        'horaires' => 'array',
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

    public const JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    /**
     * Horaires des 7 jours : [1 => ['ouverture' => '08:00', 'fermeture' => '20:00'], ..., 7 => null (fermé)].
     * Sans horaires par jour, l'ancien horaire unique s'applique à tous les jours.
     */
    public function horairesSemaine(): array
    {
        $horaires = $this->horaires;
        $unique = $this->heure_ouverture && $this->heure_fermeture
            ? ['ouverture' => substr($this->heure_ouverture, 0, 5), 'fermeture' => substr($this->heure_fermeture, 0, 5)]
            : null;

        $semaine = [];
        foreach (self::JOURS as $jour => $nom) {
            $semaine[$jour] = is_array($horaires) ? ($horaires[$jour] ?? $horaires[(string) $jour] ?? null) : $unique;
        }

        return $semaine;
    }

    /** Horaire d'aujourd'hui (ou null si fermée ce jour-là) */
    public function horaireDuJour(): ?array
    {
        return $this->horairesSemaine()[now()->dayOfWeekIso];
    }

    /**
     * Ouverte maintenant ? (de garde = toujours ouverte)
     * Gère les horaires qui passent minuit : ouverte samedi 20:00 -> 02:00 = encore ouverte dimanche à 01:00.
     */
    public function estOuverte(): bool
    {
        if ($this->est_de_garde) {
            return true;
        }

        $semaine = $this->horairesSemaine();
        $maintenant = now()->format('H:i');
        $aujourdhui = $semaine[now()->dayOfWeekIso];
        $hier = $semaine[now()->subDay()->dayOfWeekIso];

        if ($aujourdhui) {
            ['ouverture' => $o, 'fermeture' => $f] = $aujourdhui;
            if ($o <= $f ? ($maintenant >= $o && $maintenant < $f) : $maintenant >= $o) {
                return true;
            }
        }

        // Fin de la nuit commencée la veille
        return $hier && $hier['ouverture'] > $hier['fermeture'] && $maintenant < $hier['fermeture'];
    }

    /** Horaires lisibles pour l'API : [{jour: 1, nom: "Lundi", ouverture: "08:00", fermeture: "20:00"}, ...] */
    public function horairesApi(): array
    {
        $semaine = $this->horairesSemaine();

        return collect(self::JOURS)->map(fn ($nom, $jour) => [
            'jour'      => $jour,
            'nom'       => $nom,
            'ouverture' => $semaine[$jour]['ouverture'] ?? null,
            'fermeture' => $semaine[$jour]['fermeture'] ?? null,
        ])->values()->all();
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
