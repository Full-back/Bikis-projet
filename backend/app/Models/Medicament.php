<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Medicament extends Model
{
    protected $table = 'medicaments';

    protected $fillable = [
        'slug', 'code_barre', 'nom', 'dci', 'dosage', 'forme',
        'conditionnement', 'laboratoire', 'ordonnance_requise',
    ];

    protected $casts = [
        'ordonnance_requise' => 'boolean',
    ];

    public function alias(): HasMany
    {
        return $this->hasMany(MedicamentAlias::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function alternatives(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'medicament_alternatives', 'medicament_id', 'alternative_id');
    }

    /**
     * Transforme un texte pour la comparaison : "Paracétamol 500" -> "paracetamol 500".
     */
    public static function normaliser(string $texte): string
    {
        return Str::of(Str::ascii($texte))->lower()->squish()->toString();
    }
}
