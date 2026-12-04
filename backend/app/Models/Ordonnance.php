<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ordonnance extends Model
{
    protected $table = 'ordonnances';

    protected $fillable = ['user_id', 'titre', 'medecin', 'statut', 'medicaments'];

    protected $casts = [
        'medicaments' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** Format attendu par le front (même forme que l'ancien mock) */
    public function versApi(): array
    {
        return [
            'id'              => (string) $this->id,
            'titre'           => $this->titre,
            'medecin'         => $this->medecin,
            'statut'          => $this->statut,
            'imageUrl'        => null, // la photo n'est pas conservée
            'medicaments'     => $this->medicaments ?? [],
            'reservationsIds' => $this->relationLoaded('reservations')
                ? $this->reservations->pluck('id')->map(fn ($id) => (string) $id)->values()
                : [],
            'creeLe'          => $this->created_at->toIso8601String(),
        ];
    }
}
