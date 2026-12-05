<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushAbonnement extends Model
{
    protected $table = 'push_abonnements';

    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'appareil', 'derniere_utilisation'];

    protected $casts = ['derniere_utilisation' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function empreinte(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
