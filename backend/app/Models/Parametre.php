<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Paramètres généraux modifiables par l'administrateur.
 *   Parametre::get('delai_retrait_heures')  -> 24
 * Seules les clés de DEFINITIONS existent ; la valeur par défaut s'applique tant qu'elle n'est pas modifiée.
 */
class Parametre extends Model
{
    protected $table = 'parametres';
    protected $primaryKey = 'cle';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['cle', 'valeur'];

    private const CACHE = 'bikis_parametres';

    public const DEFINITIONS = [
        'delai_retrait_heures' => [
            'type' => 'int', 'defaut' => 24, 'regles' => 'integer|min:1|max:168', 'public' => false,
            'label' => 'Délai de retrait (heures)', 'aide' => 'Temps laissé au client pour récupérer une commande prête.',
        ],
        'seuil_stock_limite' => [
            'type' => 'int', 'defaut' => 5, 'regles' => 'integer|min:1|max:100', 'public' => true,
            'label' => 'Seuil « stock bas » (boîtes)', 'aide' => 'En dessous ou égal à ce nombre, le stock est affiché « limité ».',
        ],
        'inscriptions_pharmacies' => [
            'type' => 'bool', 'defaut' => true, 'regles' => 'boolean', 'public' => true,
            'label' => 'Inscriptions des pharmacies ouvertes', 'aide' => 'Permet aux pharmacies de demander un compte depuis /pro/inscription.',
        ],
        'scan_ia_actif' => [
            'type' => 'bool', 'defaut' => true, 'regles' => 'boolean', 'public' => false,
            'label' => 'Lecture d’ordonnance par IA', 'aide' => 'Désactivée : l’application utilise la lecture simple (gratuite) sur le téléphone.',
        ],
        'scan_ia_plafond_jour' => [
            'type' => 'int', 'defaut' => 200, 'regles' => 'integer|min:0|max:100000', 'public' => false,
            'label' => 'Lectures IA par jour (maximum)', 'aide' => 'Tous comptes confondus. Au-delà, lecture simple gratuite : protège la facture de l’API.',
        ],
        'telephone_support' => [
            'type' => 'string', 'defaut' => '', 'regles' => 'nullable|string|max:30', 'public' => true,
            'label' => 'Téléphone du support', 'aide' => 'Affiché aux pharmacies (inscription, compte suspendu).',
        ],
    ];

    /** Valeur d'un paramètre (typée), ou sa valeur par défaut */
    public static function get(string $cle): mixed
    {
        $definition = self::DEFINITIONS[$cle] ?? null;
        if (! $definition) {
            return null;
        }

        $valeurs = self::toutes();
        $brute = $valeurs[$cle] ?? null;

        return $brute === null ? $definition['defaut'] : self::caster($definition['type'], $brute);
    }

    /** Enregistre plusieurs paramètres et vide le cache */
    public static function enregistrer(array $valeurs): void
    {
        foreach ($valeurs as $cle => $valeur) {
            if (! isset(self::DEFINITIONS[$cle])) {
                continue;
            }
            $texte = is_bool($valeur) ? ($valeur ? '1' : '0') : (string) ($valeur ?? '');
            static::updateOrCreate(['cle' => $cle], ['valeur' => $texte]);
        }
        Cache::forget(self::CACHE);
    }

    /** Liste complète pour l'écran d'administration */
    public static function liste(bool $publicsSeulement = false): array
    {
        $resultat = [];
        foreach (self::DEFINITIONS as $cle => $def) {
            if ($publicsSeulement && ! $def['public']) {
                continue;
            }
            $resultat[$cle] = $publicsSeulement
                ? self::get($cle)
                : ['valeur' => self::get($cle), 'type' => $def['type'], 'label' => $def['label'], 'aide' => $def['aide'], 'defaut' => $def['defaut']];
        }

        return $resultat;
    }

    private static function toutes(): array
    {
        try {
            return Cache::rememberForever(self::CACHE, fn () => static::pluck('valeur', 'cle')->all());
        } catch (Throwable) {
            return []; // table absente (avant migration) : valeurs par défaut
        }
    }

    private static function caster(string $type, string $valeur): mixed
    {
        return match ($type) {
            'int'  => (int) $valeur,
            'bool' => $valeur === '1',
            default => $valeur,
        };
    }
}
