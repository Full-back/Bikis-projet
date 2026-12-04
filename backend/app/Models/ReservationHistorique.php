<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationHistorique extends Model
{
    protected $table = 'reservation_historique';

    public $timestamps = false;

    protected $fillable = ['reservation_id', 'statut', 'date'];

    protected $casts = [
        'date' => 'datetime',
    ];
}
