<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Journal des activités de la plateforme (consulté par les administrateurs).
 *   Activite::enregistrer('pharmacie.suspendue', $pharmacie, "Pharmacie X suspendue", ['motif' => ...]);
 */
class Activite extends Model
{
    protected $table = 'activites';

    public const UPDATED_AT = null; // une activité ne se modifie pas

    protected $fillable = ['user_id', 'action', 'cible_type', 'cible_id', 'description', 'details', 'ip'];

    protected $casts = [
        'details' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Enregistre une activité. Ne fait jamais échouer l'action principale :
     * si l'écriture du journal plante, on l'ignore.
     */
    public static function enregistrer(string $action, ?Model $cible, string $description, array $details = [], ?User $auteur = null): void
    {
        try {
            static::create([
                'user_id'     => $auteur?->id ?? auth()->id(),
                'action'      => $action,
                'cible_type'  => $cible ? class_basename($cible) : null,
                'cible_id'    => $cible?->getKey(),
                'description' => mb_substr($description, 0, 255),
                'details'     => $details ?: null,
                'ip'          => request()?->ip(),
            ]);
        } catch (Throwable) {
            // le journal ne doit jamais bloquer une réservation ou une connexion
        }
    }
}
