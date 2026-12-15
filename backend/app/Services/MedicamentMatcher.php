<?php

namespace App\Services;

use App\Models\Medicament;
use App\Models\MedicamentAlias;
use Illuminate\Support\Collection;

/**
 * Rapproche une ligne de texte lue sur une ordonnance (souvent avec des fautes
 * d'OCR) d'un médicament de la base, grâce à la table medicament_alias.
 *
 * Exemple : "Amoxiciline 500mg 1 gel x 3/j" -> Amoxicilline (confiance moyenne)
 */
class MedicamentMatcher
{
    /** Score minimum (0 à 1) pour accepter une correspondance approximative */
    private const SEUIL = 0.8;

    /** Alias chargés une seule fois par requête */
    private ?Collection $alias = null;

    /**
     * @return array{medicament: Medicament, confiance: string, score: float}|null
     */
    public function rapprocher(string $ligne): ?array
    {
        $texte = $this->nettoyer($ligne);
        if (mb_strlen($texte) < 3) {
            return null;
        }

        $meilleur = null;

        foreach ($this->alias() as $alias) {
            $score = $this->score($texte, $alias->alias_normalise);
            if ($score < self::SEUIL) {
                continue;
            }
            // À score égal, l'alias le plus long gagne : "paracetamol generique" est
            // plus précis que "paracetamol" pour la ligne "Paracétamol générique 500mg"
            $estMeilleur = ! $meilleur
                || $score > $meilleur['score']
                || ($score === $meilleur['score'] && strlen($alias->alias_normalise) > strlen($meilleur['alias']->alias_normalise));

            if ($estMeilleur) {
                $meilleur = ['alias' => $alias, 'score' => $score];
            }
        }

        if (! $meilleur) {
            return null;
        }

        return [
            'medicament' => $meilleur['alias']->medicament,
            'confiance'  => $meilleur['score'] >= 1.0 ? 'haute' : 'moyenne',
            'score'      => round($meilleur['score'], 2),
        ];
    }

    /** Extrait le dosage d'une ligne, ex : "500 mg" (ou null) */
    public function extraireDosage(string $ligne): ?string
    {
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s?(mg|g|ml|µg|mcg|ui)\b/iu', $ligne, $m)) {
            return $m[1] . ' ' . mb_strtolower($m[2]);
        }

        return null;
    }

    /** Minuscules, sans accents, sans dosages ni chiffres ni ponctuation */
    private function nettoyer(string $ligne): string
    {
        $texte = Medicament::normaliser($ligne);
        $texte = preg_replace('/\b\d+(?:[.,]\d+)?\s?(mg|g|ml|ug|mcg|ui|%)\b/', ' ', $texte);
        $texte = preg_replace('/[^a-z\s-]/', ' ', $texte);

        return trim(preg_replace('/\s+/', ' ', $texte));
    }

    /**
     * 1.0 si l'alias apparaît tel quel (mot entier) dans la ligne,
     * sinon la meilleure ressemblance entre l'alias et un groupe de mots de la ligne.
     */
    private function score(string $texte, string $alias): float
    {
        $alias = trim(preg_replace('/[^a-z\s-]/', ' ', $alias));
        if ($alias === '') {
            return 0;
        }

        if (preg_match('/\b' . preg_quote($alias, '/') . '\b/', $texte)) {
            return 1.0;
        }

        // Les alias très courts ("pcm", "sro") doivent être exacts : trop de faux positifs sinon
        if (mb_strlen($alias) <= 4) {
            return 0;
        }

        $motsTexte = explode(' ', $texte);
        $nbMotsAlias = count(explode(' ', $alias));
        $meilleur = 0;

        // Fenêtre glissante : compare l'alias à chaque groupe de N mots consécutifs
        for ($i = 0; $i + $nbMotsAlias <= count($motsTexte); $i++) {
            $morceau = implode(' ', array_slice($motsTexte, $i, $nbMotsAlias));
            $longueurMax = max(strlen($morceau), strlen($alias));
            $ressemblance = 1 - levenshtein($morceau, $alias) / $longueurMax;
            $meilleur = max($meilleur, $ressemblance);
        }

        // Plafonné sous 1.0 : une correspondance approximative n'est jamais "haute"
        return min($meilleur, 0.99);
    }

    private function alias(): Collection
    {
        return $this->alias ??= MedicamentAlias::whereHas('medicament', fn ($m) => $m->valides())->with('medicament')->get();
    }
}
