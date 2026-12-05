<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Reservation extends Model
{
    protected $fillable = ['user_id', 'pharmacie_id', 'ordonnance_id', 'statut', 'total', 'code_retrait', 'delai_retrait', 'motif_refus'];

    protected $casts = [
        'total' => 'integer',
        'delai_retrait' => 'datetime',
    ];

    /** Statuts encore "en cours" (les autres sont terminés) */
    public const EN_COURS = ['attente', 'acceptee', 'prete'];
    public const TERMINES = ['recuperee', 'annulee', 'refusee', 'expiree'];

    /** Passages de statut autorisés : statut actuel => statuts possibles ensuite */
    private const TRANSITIONS = [
        'attente'  => ['acceptee', 'refusee', 'annulee', 'expiree'],
        'acceptee' => ['prete', 'annulee', 'expiree'],
        'prete'    => ['recuperee', 'expiree'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pharmacie(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class);
    }

    public function ordonnance(): BelongsTo
    {
        return $this->belongsTo(Ordonnance::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(ReservationLigne::class);
    }

    public function historique(): HasMany
    {
        return $this->hasMany(ReservationHistorique::class)->orderBy('date');
    }

    public function peutPasserA(string $statut): bool
    {
        return in_array($statut, self::TRANSITIONS[$this->statut] ?? [], true);
    }

    /** Change le statut et l'enregistre dans l'historique (refuse les passages interdits) */
    public function changerStatut(string $statut, ?string $motif = null): void
    {
        if (! $this->peutPasserA($statut)) {
            throw new InvalidArgumentException("Passage de « {$this->statut} » à « {$statut} » impossible.");
        }

        $this->statut = $statut;
        if ($motif !== null) {
            $this->motif_refus = $motif;
        }
        $this->save();
        $this->historique()->create(['statut' => $statut, 'date' => now()]);

        $libelles = ['acceptee' => 'acceptée', 'refusee' => 'refusée', 'prete' => 'prête', 'recuperee' => 'récupérée', 'annulee' => 'annulée', 'expiree' => 'expirée'];
        Activite::enregistrer("reservation.{$statut}", $this,
            "Réservation N° {$this->id} " . ($libelles[$statut] ?? $statut) . ' (' . ($this->pharmacie?->nom ?? 'pharmacie') . ')',
            $motif ? ['motif' => $motif] : []);
    }

    /** Code de retrait unique de 6 caractères (sans 0/O ni 1/I pour éviter les confusions) */
    public static function genererCode(): string
    {
        do {
            $code = Str::upper(Str::random(6));
            $code = strtr($code, ['0' => 'X', 'O' => 'Y', '1' => 'Z', 'I' => 'W', 'L' => 'K']);
        } while (self::where('code_retrait', $code)->exists());

        return $code;
    }

    /** Format attendu par le frontend (identique à l'ancien mock) */
    public function versApi(): array
    {
        $pharmacie = $this->pharmacie;

        return [
            'id'           => (string) $this->id,
            'pharmacieId'  => $pharmacie->slug,
            'pharmacie'    => [
                'id'         => $pharmacie->slug,
                'name'       => $pharmacie->nom,
                'telephone'  => $pharmacie->telephone,
                'address'    => $pharmacie->adresse,
                'quartier'   => $pharmacie->quartier,
                'repere'     => $pharmacie->repere,
                'latitude'   => $pharmacie->latitude,
                'longitude'  => $pharmacie->longitude,
                'hoursToday' => ($h = $pharmacie->horaireDuJour())
                    ? str_replace(':', 'h', $h['ouverture']) . ' - ' . str_replace(':', 'h', $h['fermeture'])
                    : ($pharmacie->est_de_garde ? '24h/24' : 'Fermée aujourd’hui'),
            ],
            'ordonnanceId' => $this->ordonnance_id ? (string) $this->ordonnance_id : null,
            'medicaments'  => $this->lignes->map(fn (ReservationLigne $ligne) => [
                'nom'          => $ligne->nom,
                'dosage'       => $ligne->dosage,
                'quantite'     => $ligne->quantite,
                'prixUnitaire' => $ligne->prix_unitaire,
            ])->values(),
            'total'        => $this->total,
            'statut'       => $this->statut,
            'historique'   => $this->historique->map(fn ($etape) => [
                'statut' => $etape->statut,
                'date'   => $etape->date->toIso8601String(),
            ])->values(),
            'codeRetrait'  => $this->code_retrait,
            'delaiRetrait' => $this->delai_retrait?->toIso8601String(),
            'motifRefus'   => $this->motif_refus,
            'creeLe'       => $this->created_at->toIso8601String(),
        ];
    }
}
