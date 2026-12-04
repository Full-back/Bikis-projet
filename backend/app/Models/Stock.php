<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $table = 'stocks';

    protected $fillable = ['pharmacie_id', 'medicament_id', 'prix_unitaire', 'quantite', 'statut'];

    protected $casts = [
        'prix_unitaire' => 'integer',
        'quantite' => 'integer',
    ];

    /** En dessous (ou égal) de ce nombre de boîtes : "stock limité" */
    public const SEUIL_LIMITE = 5;

    /** Statut déduit de la quantité : la pharmacie saisit un nombre, jamais un statut incohérent */
    public static function statutPour(int $quantite): string
    {
        return match (true) {
            $quantite <= 0                  => 'rupture',
            $quantite <= self::SEUIL_LIMITE => 'limite',
            default                         => 'ok',
        };
    }

    public function pharmacie(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class);
    }

    public function medicament(): BelongsTo
    {
        return $this->belongsTo(Medicament::class);
    }
}
