<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Medicament extends Model
{
    protected $table = 'medicaments';

    protected $fillable = [
        'slug', 'code_barre', 'nom', 'dci', 'dosage', 'forme',
        'conditionnement', 'laboratoire', 'ordonnance_requise',
        'valide', 'propose_par',
    ];

    protected $casts = [
        'ordonnance_requise' => 'boolean',
        'valide'             => 'boolean',
    ];

    /** Médicaments visibles des clients (les propositions des pharmacies attendent la validation) */
    public function scopeValides(Builder $query): Builder
    {
        return $query->where('medicaments.valide', true);
    }

    public function proposePar(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class, 'propose_par');
    }

    /** Slug unique à partir du nom et du dosage : "Doliprane 1 g" -> "doliprane-1-g" (-2, -3... si déjà pris) */
    public static function slugUnique(string $texte): string
    {
        $base = Str::slug($texte) ?: 'medicament';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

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
