<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationLigne extends Model
{
    protected $table = 'reservation_lignes';

    public $timestamps = false;

    protected $fillable = ['reservation_id', 'medicament_id', 'nom', 'dosage', 'quantite', 'prix_unitaire'];

    protected $casts = [
        'quantite' => 'integer',
        'prix_unitaire' => 'integer',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function medicament(): BelongsTo
    {
        return $this->belongsTo(Medicament::class);
    }
}
