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

    /**
     * Statut déduit de la quantité : la pharmacie saisit un nombre, jamais un statut incohérent.
     * Le seuil "stock limité" est un paramètre réglable par l'administrateur.
     */
    public static function statutPour(int $quantite): string
    {
        return match (true) {
            $quantite <= 0                                        => 'rupture',
            $quantite <= (int) Parametre::get('seuil_stock_limite') => 'limite',
            default                                               => 'ok',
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
