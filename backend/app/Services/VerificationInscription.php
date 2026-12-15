<?php

namespace App\Services;

use App\Mail\CodeInscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Vérification de l'adresse email à l'inscription.
 *
 * - L'inscription est mise "en attente" (cache, 15 min) : le compte n'est créé
 *   qu'après la saisie du bon code reçu par email.
 * - Le code n'est jamais stocké en clair (empreinte HMAC avec la clé de l'application).
 * - 3 codes faux => l'adresse est bloquée temporairement (15 min).
 * - Le code peut être renvoyé 3 fois au maximum ; les essais ne sont pas remis à zéro.
 */
class VerificationInscription
{
    public const MINUTES_VALIDITE = 15;
    public const MINUTES_BLOCAGE = 15;
    public const ESSAIS_MAX = 3;
    public const RENVOIS_MAX = 3;

    /** Démarre (ou redémarre) une inscription en attente et envoie le code */
    public function demarrer(array $donnees): void
    {
        $email = $donnees['email'];
        $code = $this->nouveauCode();

        Cache::put($this->cleAttente($email), [
            'donnees' => $donnees, // mot de passe déjà haché par l'appelant
            'code'    => $this->empreinte($email, $code),
            'essais'  => 0,
            'renvois' => 0,
        ], now()->addMinutes(self::MINUTES_VALIDITE));

        try {
            Mail::to($email)->send(new CodeInscription($donnees['name'], $code, self::MINUTES_VALIDITE));
        } catch (\Throwable $e) {
            // Email non parti : pas d'inscription en attente « fantôme »
            Cache::forget($this->cleAttente($email));
            throw $e;
        }
    }

    /**
     * Vérifie le code. Renvoie les données d'inscription si le code est bon.
     * Sinon : ['erreur' => 'bloque'|'expire'|'incorrect', 'restants' => n]
     */
    public function verifier(string $email, string $code): array
    {
        if ($this->estBloque($email)) {
            return ['erreur' => 'bloque'];
        }
        $attente = Cache::get($this->cleAttente($email));
        if (! $attente) {
            return ['erreur' => 'expire'];
        }

        if (hash_equals($attente['code'], $this->empreinte($email, $code))) {
            Cache::forget($this->cleAttente($email));

            return ['donnees' => $attente['donnees']];
        }

        $attente['essais']++;
        if ($attente['essais'] >= self::ESSAIS_MAX) {
            Cache::forget($this->cleAttente($email));
            Cache::put($this->cleBlocage($email), now()->addMinutes(self::MINUTES_BLOCAGE)->timestamp, now()->addMinutes(self::MINUTES_BLOCAGE));

            return ['erreur' => 'bloque'];
        }
        // On garde l'expiration d'origine : réessayer ne prolonge pas la validité du code
        Cache::put($this->cleAttente($email), $attente, now()->addMinutes(self::MINUTES_VALIDITE));

        return ['erreur' => 'incorrect', 'restants' => self::ESSAIS_MAX - $attente['essais']];
    }

    /** Nouveau code pour l'inscription en attente. Renvoie 'ok' | 'bloque' | 'expire' | 'limite' */
    public function renvoyer(string $email): string
    {
        if ($this->estBloque($email)) {
            return 'bloque';
        }
        $attente = Cache::get($this->cleAttente($email));
        if (! $attente) {
            return 'expire';
        }
        if ($attente['renvois'] >= self::RENVOIS_MAX) {
            return 'limite';
        }

        $code = $this->nouveauCode();
        $attente['code'] = $this->empreinte($email, $code);
        $attente['renvois']++;
        Cache::put($this->cleAttente($email), $attente, now()->addMinutes(self::MINUTES_VALIDITE));
        Mail::to($email)->send(new CodeInscription($attente['donnees']['name'], $code, self::MINUTES_VALIDITE));

        return 'ok';
    }

    public function estBloque(string $email): bool
    {
        return Cache::has($this->cleBlocage($email));
    }

    /** Minutes restantes avant la fin du blocage (au moins 1) */
    public function minutesBlocage(string $email): int
    {
        $fin = (int) Cache::get($this->cleBlocage($email), 0);

        return max(1, (int) ceil(($fin - now()->timestamp) / 60));
    }

    // ---------------------------------------------------------------------

    private function nouveauCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function empreinte(string $email, string $code): string
    {
        return hash_hmac('sha256', $email . '|' . $code, (string) config('app.key'));
    }

    private function cleAttente(string $email): string
    {
        return 'inscription_attente:' . sha1($email);
    }

    private function cleBlocage(string $email): string
    {
        return 'inscription_bloque:' . sha1($email);
    }
}
