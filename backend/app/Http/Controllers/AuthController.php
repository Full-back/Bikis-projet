<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Parametre;
use App\Models\Pharmacie;
use App\Models\User;
use App\Services\VerificationInscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * - Avec un email : rien n'est créé tout de suite, un code est envoyé (réponse 202).
     *   Le compte est créé par POST /api/register/verifier avec le bon code.
     * - Téléphone seul : compte créé directement (pas encore de vérification SMS).
     */
    public function register(Request $request, VerificationInscription $verification)
    {
        if ($request->filled('email')) {
            $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        }

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'nullable|required_without:phone|email|unique:users,email',
            'phone'          => 'nullable|required_without:email|string|unique:users,phone',
            'date_naissance' => 'nullable|date|before:today',
            'password'       => 'required|string|min:8|confirmed',
        ], [
            // Message neutre : ne confirme pas à un inconnu qu'un compte existe avec cet email
            'email.unique' => 'Inscription impossible avec cet email. Déjà inscrit ? Connectez-vous.',
            'phone.unique' => 'Inscription impossible avec ce numéro. Déjà inscrit ? Connectez-vous.',
        ]);

        if (! empty($data['email'])) {
            if ($verification->estBloque($data['email'])) {
                return $this->reponseBloquee($verification, $data['email']);
            }
            // Mot de passe haché dès maintenant : jamais conservé en clair, même dans le cache
            $data['password'] = Hash::make($data['password']);
            try {
                $verification->demarrer($data);
            } catch (\Throwable $e) {
                return $this->envoiEmailImpossible($e);
            }

            return response()->json([
                'verification_requise' => true,
                'email'                => $data['email'],
                'minutes'              => VerificationInscription::MINUTES_VALIDITE,
                'message'              => "Un code à 6 chiffres a été envoyé à {$data['email']}.",
            ], 202);
        }

        return $this->creerCompteClient($data);
    }

    /** POST /api/register/verifier  { email, code } — crée le compte si le code est bon */
    public function verifierInscription(Request $request, VerificationInscription $verification)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'code'  => 'required|string|max:10',
        ]);
        $email = strtolower(trim($data['email']));
        $code = preg_replace('/\D/', '', $data['code']);

        $resultat = $verification->verifier($email, $code);

        return match ($resultat['erreur'] ?? null) {
            'bloque'    => $this->reponseBloquee($verification, $email),
            'expire'    => response()->json(['code' => 'expire', 'message' => 'Ce code a expiré. Recommencez l’inscription.'], 410),
            'incorrect' => response()->json([
                'code'     => 'incorrect',
                'restants' => $resultat['restants'],
                'message'  => 'Code incorrect. Il vous reste ' . $resultat['restants'] . ' essai' . ($resultat['restants'] > 1 ? 's' : '') . '.',
            ], 422),
            // Bon code. Revérifie l'unicité : un compte a pu être créé entre-temps avec ces coordonnées.
            default     => User::where('email', $resultat['donnees']['email'])
                    ->when($resultat['donnees']['phone'] ?? null, fn ($q, $p) => $q->orWhere('phone', $p))->exists()
                ? response()->json(['code' => 'existe', 'message' => 'Un compte existe déjà avec ces coordonnées. Connectez-vous.'], 409)
                : $this->creerCompteClient($resultat['donnees'] + ['email_verified_at' => now()]),
        };
    }

    /** POST /api/register/renvoyer  { email } */
    public function renvoyerCode(Request $request, VerificationInscription $verification)
    {
        $email = strtolower(trim($request->validate(['email' => 'required|email|max:255'])['email']));

        try {
            $resultat = $verification->renvoyer($email);
        } catch (\Throwable $e) {
            return $this->envoiEmailImpossible($e);
        }

        return match ($resultat) {
            'ok'     => response()->json(['message' => 'Un nouveau code a été envoyé.']),
            'bloque' => $this->reponseBloquee($verification, $email),
            'limite' => response()->json(['code' => 'limite', 'message' => 'Nombre maximum de renvois atteint. Recommencez l’inscription dans quelques minutes.'], 429),
            default  => response()->json(['code' => 'expire', 'message' => 'Ce code a expiré. Recommencez l’inscription.'], 410),
        };
    }

    /** Le service d'email a refusé l'envoi : message clair au client, détail dans le journal */
    private function envoiEmailImpossible(\Throwable $e)
    {
        report($e);

        return response()->json([
            'code'    => 'email_indisponible',
            'message' => 'Impossible d’envoyer l’email de confirmation à cette adresse pour le moment. Vérifiez l’adresse ou inscrivez-vous avec votre numéro de téléphone.',
        ], 503);
    }

    private function reponseBloquee(VerificationInscription $verification, string $email)
    {
        $minutes = $verification->minutesBlocage($email);

        return response()->json([
            'code'    => 'bloque',
            'minutes' => $minutes,
            'message' => "Trop de codes incorrects : cette adresse est bloquée pendant {$minutes} min. Réessayez plus tard.",
        ], 429);
    }

    private function creerCompteClient(array $data)
    {
        $verifieLe = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);

        $user = User::create($data);
        if ($verifieLe) {
            $user->forceFill(['email_verified_at' => $verifieLe])->save();
        }
        $token = $user->createToken('bikis')->plainTextToken;
        Activite::enregistrer('inscription.client', $user, "Nouveau client : {$user->name}", [], $user);

        // Suggestion d'aidant pour les seniors (seuil modifiable)
        $suggereAidant = $user->date_naissance
            && $user->date_naissance->age >= 60;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'suggere_aidant' => $suggereAidant,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'identifiant' => 'required|string',
            'password'    => 'required|string',
        ]);

        $user = User::where('email', $request->identifiant)
            ->orWhere('phone', $request->identifiant)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'identifiant' => ['Identifiants incorrects.'],
            ]);
        }

        // Seuls les clients ouvrent une session dans l'espace client :
        // pharmacie → /api/pro/login, administrateur → /api/admin/login.
        if ($user->role === 'pharmacien') {
            throw ValidationException::withMessages([
                'identifiant' => ['Ce compte est un compte pharmacie. Connectez-vous depuis l’espace pharmacie.'],
            ]);
        }
        if ($user->role !== 'client') {
            throw ValidationException::withMessages([
                'identifiant' => ['Identifiants incorrects.'],
            ]);
        }
        $this->verifierNonSuspendu($user, 'identifiant');

        return $this->ouvrirSession($user, 'bikis', 'connexion.client');
    }

    /**
     * POST /api/pro/login — connexion de l'espace pharmacie.
     * N'accepte que les comptes pharmaciens : un compte client ne reçoit pas de jeton.
     */
    public function loginPro(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', strtolower(trim($request->email)))->first();

        // Même message si l'email n'existe pas, si le mot de passe est faux
        // ou si ce n'est pas un pharmacien : on ne révèle pas quels comptes existent.
        if (! $user || ! Hash::check($request->password, $user->password) || ! $user->estPharmacien()) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects ou compte non rattaché à une pharmacie.'],
            ]);
        }
        $this->verifierNonSuspendu($user, 'email');

        // Mot de passe correct : on peut dire au titulaire où en est sa pharmacie
        $pharmacie = $user->pharmacie;
        if ($pharmacie->statut === 'en_attente') {
            throw ValidationException::withMessages(['email' => ['Votre pharmacie est en attente de validation par l’équipe Bikis. Vous serez prévenu dès son activation.']]);
        }
        if ($pharmacie->statut === 'suspendue') {
            $motif = $pharmacie->motif_suspension ? " Motif : {$pharmacie->motif_suspension}." : '';
            throw ValidationException::withMessages(['email' => ["Le compte de votre pharmacie est suspendu.{$motif} Contactez le support Bikis."]]);
        }

        return $this->ouvrirSession($user, 'bikis-pro', 'connexion.pharmacie');
    }

    /** POST /api/admin/login — administrateurs uniquement */
    public function loginAdmin(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', strtolower(trim($request->email)))->first();

        if (! $user || ! Hash::check($request->password, $user->password) || $user->role !== 'admin') {
            throw ValidationException::withMessages(['email' => ['Identifiants incorrects.']]);
        }
        $this->verifierNonSuspendu($user, 'email');

        return $this->ouvrirSession($user, 'bikis-admin', 'connexion.admin');
    }

    /**
     * POST /api/pro/inscription — une pharmacie demande à rejoindre Bikis.
     * Elle reste "en attente" (invisible, connexion impossible) jusqu'à l'activation par un administrateur.
     */
    public function inscriptionPharmacie(Request $request)
    {
        if (! Parametre::get('inscriptions_pharmacies')) {
            return response()->json(['message' => 'Les inscriptions de pharmacies sont fermées pour le moment.'], 403);
        }

        $data = $request->validate([
            'pharmacie'   => 'required|string|max:120',
            'telephone'   => 'required|string|max:30',
            'quartier'    => 'required|string|max:80',
            'adresse'     => 'nullable|string|max:200',
            'responsable' => 'required|string|max:255',
            'email'       => 'required|email|max:255|unique:users,email',
            'password'    => 'required|string|min:8|confirmed',
        ]);

        [$pharmacie, $user] = DB::transaction(function () use ($data) {
            $base = Str::slug($data['pharmacie']) ?: 'pharmacie';
            $slug = $base;
            for ($i = 2; Pharmacie::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            $pharmacie = Pharmacie::create([
                'slug'      => $slug,
                'nom'       => trim($data['pharmacie']),
                'telephone' => $data['telephone'],
                'quartier'  => $data['quartier'],
                'adresse'   => $data['adresse'] ?? null,
                'actif'     => false,
            ]);
            $pharmacie->statut = 'en_attente';
            $pharmacie->save();

            $user = User::create([
                'name'     => $data['responsable'],
                'email'    => strtolower(trim($data['email'])),
                'phone'    => null,
                'password' => $data['password'],
            ]);
            $user->role = 'pharmacien';
            $user->pharmacie_id = $pharmacie->id;
            $user->save();

            return [$pharmacie, $user];
        });

        Activite::enregistrer('inscription.pharmacie', $pharmacie, "Demande d’inscription : {$pharmacie->nom} ({$pharmacie->quartier})", ['email' => $user->email], $user);

        return response()->json([
            'message' => 'Demande envoyée. L’équipe Bikis va vérifier votre pharmacie et activer votre compte.',
        ], 201);
    }

    /** GET /api/parametres/publics — réglages utiles aux pages publiques */
    public function parametresPublics()
    {
        return response()->json(Parametre::liste(publicsSeulement: true));
    }

    public function me(Request $request)
    {
        return $this->versApi($request->user());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'email'          => 'sometimes|nullable|email|unique:users,email,' . $user->id,
            'phone'          => 'sometimes|nullable|string|unique:users,phone,' . $user->id,
            'date_naissance' => 'sometimes|nullable|date|before:today',
        ]);

        $user->update($data);

        return $this->versApi($user);
    }

    /**
     * PUT /api/me/password  { actuel, password, password_confirmation }
     * Les autres sessions sont fermées ; celle en cours reste ouverte.
     */
    public function changerMotDePasse(Request $request)
    {
        $user = $request->user();
        $minimum = $user->role === 'admin' ? 10 : 8;

        $data = $request->validate([
            'actuel'   => 'required|string',
            'password' => "required|string|min:{$minimum}|max:128|confirmed|different:actuel",
        ]);

        if (! Hash::check($data['actuel'], $user->password)) {
            throw ValidationException::withMessages(['actuel' => ['Mot de passe actuel incorrect.']]);
        }

        $user->password = $data['password'];
        $user->save();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        Activite::enregistrer('compte.mot_de_passe', $user, "Mot de passe changé : {$user->name}", [], $user);

        return response()->json(['message' => 'Mot de passe modifié. Vos autres appareils ont été déconnectés.']);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté']);
    }

    // ---------------------------------------------------------------------

    private function verifierNonSuspendu(User $user, string $champ): void
    {
        if (! $user->actif) {
            throw ValidationException::withMessages([$champ => ['Ce compte est suspendu. Contactez le support Bikis.']]);
        }
    }

    private function ouvrirSession(User $user, string $nomJeton, string $action)
    {
        $user->forceFill(['derniere_connexion' => now()])->save();
        Activite::enregistrer($action, $user, "Connexion de {$user->name}", [], $user);

        return response()->json([
            'user'  => $this->versApi($user),
            // Administration : session courte (8 h) ; sinon la durée par défaut de config/sanctum.php
            'token' => $user->createToken($nomJeton, ['*'], $nomJeton === 'bikis-admin' ? now()->addHours(8) : null)->plainTextToken,
        ]);
    }

    /** Utilisateur + autorisations effectives (utile au front de l'administration) */
    private function versApi(User $user): array
    {
        return $user->toArray() + ['permissions_effectives' => $user->permissionsEffectives()];
    }
}
