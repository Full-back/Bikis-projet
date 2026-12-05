<?php

namespace App\Services;

use App\Models\Pharmacie;
use App\Models\PushAbonnement;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Envoi des notifications push. Ne lance jamais d'exception :
 * une notification ratée ne doit pas faire échouer une réservation.
 */
class NotificationPush
{
    public static function estConfigure(): bool
    {
        return filled(config('services.webpush.public')) && filled(config('services.webpush.private'));
    }

    /** Nouvelle réservation : prévient tous les comptes actifs de la pharmacie */
    public static function nouvelleReservation(Reservation $reservation): void
    {
        $reservation->loadMissing(['lignes', 'pharmacie']);
        $articles = $reservation->lignes->map(fn ($l) => "{$l->nom} ×{$l->quantite}")->implode(', ');

        self::envoyerAPharmacie($reservation->pharmacie, [
            'titre' => 'Nouvelle réservation N° ' . $reservation->id,
            'corps' => $articles . ' — ' . number_format($reservation->total, 0, ',', ' ') . ' FCFA'
                . ($reservation->ordonnance_id ? ' · avec ordonnance' : ''),
            'url'   => '/pro/reservations/' . $reservation->id,
            'tag'   => 'reservation-' . $reservation->id, // une seule notification par réservation
        ]);
    }

    /** @return int nombre de notifications envoyées */
    public static function envoyerAPharmacie(Pharmacie $pharmacie, array $message): int
    {
        $ids = $pharmacie->comptes()->where('actif', true)->pluck('id');

        return self::envoyer(PushAbonnement::whereIn('user_id', $ids)->get(), $message);
    }

    public static function envoyerAUtilisateur(User $user, array $message): int
    {
        return self::envoyer(PushAbonnement::where('user_id', $user->id)->get(), $message);
    }

    /** @param Collection<PushAbonnement> $abonnements */
    private static function envoyer(Collection $abonnements, array $message): int
    {
        if ($abonnements->isEmpty() || ! self::estConfigure()) {
            return 0;
        }

        try {
            $webPush = new WebPush(['VAPID' => [
                'subject'    => config('services.webpush.sujet'),
                'publicKey'  => config('services.webpush.public'),
                'privateKey' => config('services.webpush.private'),
            ]], ['TTL' => 3600, 'urgency' => 'high']);

            $charge = json_encode($message + ['icone' => '/images/bikis-logo-192x192.png'], JSON_UNESCAPED_UNICODE);
            foreach ($abonnements as $a) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $a->endpoint,
                    'keys'     => ['p256dh' => $a->p256dh, 'auth' => $a->auth],
                ]), $charge);
            }

            $envoyes = 0;
            $parEndpoint = $abonnements->keyBy('endpoint');
            foreach ($webPush->flush() as $rapport) {
                $abonnement = $parEndpoint[$rapport->getEndpoint()] ?? null;
                if ($rapport->isSuccess()) {
                    $envoyes++;
                    $abonnement?->forceFill(['derniere_utilisation' => now()])->save();
                } elseif ($rapport->isSubscriptionExpired()) {
                    // Navigateur désinstallé ou notifications retirées : on oublie cet appareil
                    $abonnement?->delete();
                } else {
                    Log::warning('Push refusé', ['raison' => $rapport->getReason()]);
                }
            }

            return $envoyes;
        } catch (\Throwable $e) {
            Log::error('Push impossible : ' . $e->getMessage());
            return 0;
        }
    }
}
