<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicamentAlias extends Model
{
    protected $table = 'medicament_alias';

    protected $fillable = ['medicament_id', 'alias', 'alias_normalise'];

    protected static function booted(): void
    {
        // Remplit automatiquement alias_normalise à chaque enregistrement
        static::saving(function (MedicamentAlias $alias) {
            $alias->alias_normalise = Medicament::normaliser($alias->alias);
        });
    }

    public function medicament(): BelongsTo
    {
        return $this->belongsTo(Medicament::class);
    }
}
