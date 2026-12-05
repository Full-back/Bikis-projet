<?php

namespace App\Http\Controllers\Pro;

use App\Http\Controllers\Controller;
use App\Models\PushAbonnement;
use App\Services\NotificationPush;
use Illuminate\Http\Request;

/**
 * Abonnement de l'appareil du pharmacien aux notifications push.
 */
class PushController extends Controller
{
    /** Chrome/Edge/Android (Google), Firefox (Mozilla), Edge (Windows), Safari/iPhone (Apple) */
    private const SERVICES_PUSH = '/^(fcm\.googleapis\.com|android\.googleapis\.com|updates\.push\.services\.mozilla\.com|[a-z0-9-]+\.notify\.windows\.com|web\.push\.apple\.com)$/i';

    /** GET /api/pro/push : clé publique + cet appareil est-il abonné ? */
    public function etat(Request $request)
    {
        $endpoint = $request->query('endpoint');

        return response()->json([
            'disponible' => NotificationPush::estConfigure(),
            'clePublique' => config('services.webpush.public'),
            'abonne' => is_string($endpoint) && PushAbonnement::where('user_id', $request->user()->id)
                ->where('endpoint_hash', PushAbonnement::empreinte($endpoint))->exists(),
            'appareils' => PushAbonnement::where('user_id', $request->user()->id)->count(),
        ]);
    }

    /** POST /api/pro/push  { endpoint, keys: { p256dh, auth } } — format de PushSubscription.toJSON() */
    public function abonner(Request $request)
    {
        $data = $request->validate([
            'endpoint'    => 'required|url:https|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth'   => 'required|string|max:255',
        ]);

        // Seuls les services de push des navigateurs sont acceptés (le serveur envoie des requêtes à cette adresse)
        $hote = (string) parse_url($data['endpoint'], PHP_URL_HOST);
        if (! preg_match(self::SERVICES_PUSH, $hote)) {
            return response()->json(['message' => 'Service de notification non reconnu.'], 422);
        }

        // Un appareil appartient au dernier compte qui s'y est abonné
        PushAbonnement::updateOrCreate(
            ['endpoint_hash' => PushAbonnement::empreinte($data['endpoint'])],
            [
                'user_id'  => $request->user()->id,
                'endpoint' => $data['endpoint'],
                'p256dh'   => $data['keys']['p256dh'],
                'auth'     => $data['keys']['auth'],
                'appareil' => substr((string) $request->userAgent(), 0, 120),
            ],
        );

        return response()->json(['abonne' => true], 201);
    }

    /** DELETE /api/pro/push  { endpoint } */
    public function desabonner(Request $request)
    {
        $endpoint = (string) $request->validate(['endpoint' => 'required|string|max:2000'])['endpoint'];
        PushAbonnement::where('user_id', $request->user()->id)->where('endpoint_hash', PushAbonnement::empreinte($endpoint))->delete();

        return response()->json(['abonne' => false]);
    }

    /** POST /api/pro/push/test : envoie une notification d'essai sur les appareils du compte */
    public function test(Request $request)
    {
        $envoyes = NotificationPush::envoyerAUtilisateur($request->user(), [
            'titre' => 'Notifications Bikis Pro activées ✅',
            'corps' => 'Vous serez prévenu à chaque nouvelle réservation.',
            'url'   => '/pro',
            'tag'   => 'test',
        ]);

        return $envoyes
            ? response()->json(['envoyes' => $envoyes])
            : response()->json(['message' => 'Aucun appareil n’a reçu la notification. Réactivez les notifications sur cet appareil.'], 422);
    }
}
