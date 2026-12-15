<?php

namespace App\Services;

use App\Models\Medicament;
use App\Models\Stock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Options as OptionsCsv;
use OpenSpout\Reader\CSV\Reader as LecteurCsv;
use OpenSpout\Reader\ODS\Reader as LecteurOds;
use OpenSpout\Reader\XLSX\Reader as LecteurXlsx;

/**
 * Lecture d'un fichier de stock (Excel .xlsx, .csv, .ods) envoyé par une pharmacie
 * et rapprochement de chaque ligne avec la base Bikis.
 *
 * Colonnes reconnues (en-tête, peu importe l'ordre, la casse ou les accents) :
 *   code-barres / EAN / CIP     -> rapprochement le plus fiable
 *   médicament / désignation    -> utilisé si pas de code-barres
 *   quantité / qté / stock      -> obligatoire
 *   prix / prix unitaire / PU   -> facultatif (obligatoire pour un médicament nouveau dans le catalogue)
 *
 * Un médicament absent de la base Bikis (avec nom + prix) est "nouveau" : il est créé en attente
 * de validation par un administrateur et entre tout de suite dans le stock de la pharmacie.
 * Les propositions en attente d'autres pharmacies sont reconnues (même code-barres = même médicament).
 */
class ImportStocks
{
    public const MAX_LIGNES = 5000;

    private const COLONNES = [
        'code'     => ['codebarre', 'codebarres', 'code', 'ean', 'ean13', 'cip', 'cip13', 'gtin', 'codeean'],
        'nom'      => ['medicament', 'designation', 'nom', 'produit', 'libelle', 'article', 'nomduproduit', 'nomcommercial'],
        'dosage'   => ['dosage'],
        'quantite' => ['quantite', 'qte', 'qty', 'stock', 'quantiteenstock', 'stockdisponible', 'quantitestock', 'qtestock', 'qtedisponible'],
        'prix'     => ['prix', 'prixunitaire', 'pu', 'prixdevente', 'prixvente', 'pv', 'tarif', 'prixfcfa', 'prixunitairefcfa'],
    ];

    /**
     * Analyse le fichier sans rien modifier.
     * @return array{lignes: array, resume: array, colonnes: array}
     */
    public function analyser(UploadedFile $fichier, int $pharmacieId): array
    {
        [$entete, $lignesBrutes] = $this->lire($fichier);
        $colonnes = $this->reconnaitreColonnes($entete);

        $stocks = Stock::where('pharmacie_id', $pharmacieId)->get()->keyBy('medicament_id');
        $medicaments = Medicament::all();
        $parCode = $medicaments->filter(fn ($m) => $m->code_barre && $this->normaliserCode($m->code_barre) !== '')
            ->keyBy(fn ($m) => $this->normaliserCode($m->code_barre));
        // Le nom seul, ou "nom + dosage" (ex : "Doliprane 1g")
        $parNom = [];
        foreach ($medicaments as $m) {
            $parNom[$this->normaliser($m->nom . ' ' . $m->dosage)] ??= $m;
            $parNom[$this->normaliser($m->nom)] ??= $m;
        }

        $resultat = [];
        $vus = []; // medicament_id => numéro de ligne (doublons)
        $vusNouveaux = []; // code ou nom d'un médicament nouveau => numéro de ligne
        foreach ($lignesBrutes as $numero => $valeurs) {
            // Valeur d'une colonne (null si la colonne n'existe pas dans ce fichier)
            $cellule = fn (string $type) => isset($colonnes[$type]) ? ($valeurs[$colonnes[$type]] ?? null) : null;
            $code = $this->texte($cellule('code'));
            $nom = $this->texte($cellule('nom'));
            $dosage = $this->texte($cellule('dosage'));
            if ($code === '' && $nom === '' && $this->texte($cellule('quantite')) === '') {
                continue; // ligne vide
            }

            $ligne = ['ligne' => $numero, 'code' => $code, 'nomFichier' => trim("$nom $dosage")];
            $quantite = $this->nombre($cellule('quantite'));
            $prix = $this->nombre($cellule('prix'));

            $codeNormalise = $this->normaliserCode($code);
            $medicament = $codeNormalise !== '' ? $parCode[$codeNormalise] ?? null : null;
            if (! $medicament && $nom !== '') {
                // Par le nom : avec le dosage s'il est donné (sinon "X 50 mg" serait pris pour "X 400 mg")
                $medicament = $parNom[$this->normaliser("$nom $dosage")] ?? ($dosage === '' ? $parNom[$this->normaliser($nom)] ?? null : null);
                // Deux codes-barres différents = deux produits différents, même si le nom est identique
                if ($medicament && $codeNormalise !== '' && $medicament->code_barre && $this->normaliserCode($medicament->code_barre) !== $codeNormalise) {
                    $medicament = null;
                }
            }

            if (! $medicament) {
                // Pas encore dans la base Bikis : proposé comme nouveau médicament (validé ensuite par l'admin)
                $cleNouveau = $codeNormalise !== '' ? "code:$codeNormalise" : 'nom:' . $this->normaliser("$nom $dosage");
                $message = match (true) {
                    $nom === ''                                     => 'Médicament inconnu : indiquez son nom pour l’ajouter.',
                    ! $this->quantiteValide($quantite)              => 'Quantité invalide (nombre entier attendu).',
                    $prix === null                                  => 'Nouveau médicament : indiquez son prix.',
                    $prix < 1 || $prix > 10000000                   => 'Prix invalide.',
                    isset($vusNouveaux[$cleNouveau])                => "En double avec la ligne {$vusNouveaux[$cleNouveau]}.",
                    default                                         => null,
                };
                if ($message) {
                    $resultat[] = $ligne + ['type' => $nom === '' ? 'inconnu' : 'erreur', 'message' => $message];
                    continue;
                }
                $vusNouveaux[$cleNouveau] = $numero;
                $resultat[] = $ligne + [
                    'type'     => 'nouveau',
                    'nom'      => mb_substr($nom, 0, 150),
                    'dosage'   => $dosage !== '' ? mb_substr($dosage, 0, 60) : null,
                    'quantite' => (int) $quantite,
                    'prix'     => (int) round($prix),
                    'message'  => 'Nouveau dans la base Bikis : visible des clients après validation.',
                ];
                continue;
            }
            $ligne += ['medicamentId' => $medicament->id, 'medicament' => trim("{$medicament->nom} {$medicament->dosage}")];

            if (! $this->quantiteValide($quantite)) {
                $resultat[] = $ligne + ['type' => 'erreur', 'message' => 'Quantité invalide (nombre entier attendu).'];
                continue;
            }
            if ($prix !== null && ($prix < 1 || $prix > 10000000)) {
                $resultat[] = $ligne + ['type' => 'erreur', 'message' => 'Prix invalide.'];
                continue;
            }
            if (isset($vus[$medicament->id])) {
                $resultat[] = $ligne + ['type' => 'erreur', 'message' => "En double avec la ligne {$vus[$medicament->id]}."];
                continue;
            }
            $vus[$medicament->id] = $numero;

            $stock = $stocks[$medicament->id] ?? null;
            $ligne += ['quantite' => (int) $quantite, 'prix' => $prix !== null ? (int) round($prix) : null];

            if ($stock) {
                $ligne += ['stockId' => $stock->id, 'ancienneQuantite' => $stock->quantite, 'ancienPrix' => $stock->prix_unitaire];
                $inchange = $stock->quantite === $ligne['quantite'] && ($ligne['prix'] === null || $ligne['prix'] === $stock->prix_unitaire);
                $resultat[] = $ligne + ['type' => $inchange ? 'inchange' : 'maj'];
            } elseif ($ligne['prix'] === null) {
                $resultat[] = $ligne + ['type' => 'erreur', 'message' => 'Nouveau dans votre catalogue : indiquez son prix.'];
            } else {
                $resultat[] = $ligne + ['type' => 'ajout'];
            }
        }

        $absents = $stocks->keys()->diff(array_keys($vus))->count();

        return [
            'colonnes' => array_map(fn ($i) => $entete[$i] ?? null, $colonnes),
            'lignes'   => $resultat,
            'resume'   => collect(['maj', 'ajout', 'nouveau', 'inchange', 'inconnu', 'erreur'])->mapWithKeys(fn ($t) => [$t => collect($resultat)->where('type', $t)->count()])->all()
                + ['absents' => $absents],
        ];
    }

    // ------------------------------------------------------------------ lecture

    /** @return array{0: array<int,string>, 1: array<int, array>} en-tête + lignes indexées par leur numéro dans le fichier */
    /**
     * Un .xlsx / .ods est une archive zip : un fichier de quelques Ko peut se décompresser
     * en plusieurs Go et saturer le serveur. On additionne les tailles décompressées annoncées.
     */
    private function refuserBombeZip(string $chemin): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($chemin) !== true) {
            throw ValidationException::withMessages(['fichier' => 'Fichier illisible ou endommagé.']);
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += (int) ($zip->statIndex($i)['size'] ?? 0);
        }
        $nb = $zip->numFiles;
        $zip->close();

        if ($total > 50 * 1024 * 1024 || $nb > 1000) {
            throw ValidationException::withMessages(['fichier' => 'Fichier trop volumineux une fois ouvert (50 Mo maximum).']);
        }
    }

    private function lire(UploadedFile $fichier): array
    {
        $extension = strtolower($fichier->getClientOriginalExtension());
        $chemin = $fichier->getRealPath();

        $lecteur = match ($extension) {
            'xlsx'        => new LecteurXlsx(),
            'ods'         => new LecteurOds(),
            'csv', 'txt'  => $this->lecteurCsv($chemin),
            default       => throw ValidationException::withMessages(['fichier' => 'Format non pris en charge : utilisez un fichier Excel (.xlsx), .csv ou .ods.']),
        };
        if (in_array($extension, ['xlsx', 'ods'], true)) {
            $this->refuserBombeZip($chemin);
        }

        $entete = null;
        $lignes = [];
        try {
            $lecteur->open($chemin);
            foreach ($lecteur->getSheetIterator() as $feuille) { // première feuille seulement
                $numero = 0;
                foreach ($feuille->getRowIterator() as $row) {
                    $numero++;
                    $valeurs = $row->toArray();
                    if ($entete === null) {
                        // L'en-tête est la première ligne qui contient une colonne "quantité" (titres éventuels au-dessus)
                        if ($numero <= 15 && $this->contientQuantite($valeurs)) {
                            $entete = array_map(fn ($v) => $this->texte($v), $valeurs);
                        }
                        continue;
                    }
                    if (count($lignes) >= self::MAX_LIGNES) {
                        throw ValidationException::withMessages(['fichier' => 'Fichier trop long : ' . self::MAX_LIGNES . ' lignes maximum.']);
                    }
                    $lignes[$numero] = $valeurs;
                }
                break;
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['fichier' => 'Impossible de lire ce fichier. Vérifiez qu’il n’est pas protégé par un mot de passe ou abîmé.']);
        } finally {
            try { $lecteur->close(); } catch (\Throwable) { /* déjà fermé */ }
        }

        if ($entete === null) {
            throw ValidationException::withMessages(['fichier' => 'Colonne « Quantité » introuvable. La première ligne du tableau doit contenir les titres (Code-barres, Médicament, Quantité, Prix).']);
        }

        return [$entete, $lignes];
    }

    /** Les CSV d'Excel en français utilisent ";" et souvent l'encodage Windows */
    private function lecteurCsv(string $chemin): LecteurCsv
    {
        $debut = (string) file_get_contents($chemin, false, null, 0, 4096);
        $options = new OptionsCsv();
        $premiereLigne = strtok($debut, "\n") ?: '';
        $options->FIELD_DELIMITER = collect([';', ',', "\t"])->sortByDesc(fn ($s) => substr_count($premiereLigne, $s))->first();
        if (! mb_check_encoding($debut, 'UTF-8')) {
            $options->ENCODING = 'Windows-1252';
        }

        return new LecteurCsv($options);
    }

    private function contientQuantite(array $valeurs): bool
    {
        return collect($valeurs)->contains(fn ($v) => in_array($this->cle($v), self::COLONNES['quantite'], true));
    }

    /** @return array<string,int> type de colonne => index */
    private function reconnaitreColonnes(array $entete): array
    {
        $colonnes = [];
        foreach ($entete as $index => $titre) {
            $cle = $this->cle($titre);
            foreach (self::COLONNES as $type => $synonymes) {
                if (! isset($colonnes[$type]) && in_array($cle, $synonymes, true)) {
                    $colonnes[$type] = $index;
                    break;
                }
            }
        }
        if (! isset($colonnes['code']) && ! isset($colonnes['nom'])) {
            throw ValidationException::withMessages(['fichier' => 'Il faut une colonne « Code-barres » ou « Médicament » pour reconnaître les produits.']);
        }

        return $colonnes;
    }

    // ------------------------------------------------------------------ outils

    private function texte(mixed $v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
            return number_format($v, 0, '', ''); // code-barres lu comme nombre par Excel
        }

        return trim((string) $v);
    }

    /** "1 500", "1500 FCFA", "12,0", 12.0 -> nombre ; vide -> null */
    private function nombre(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $t = str_replace([' ', "\u{00A0}", "\u{202F}"], '', preg_replace('/fcfa|xaf|f$/i', '', trim((string) $v)));
        if ($t === '') {
            return null;
        }
        $t = str_replace(',', '.', $t);

        return is_numeric($t) ? (float) $t : null;
    }

    private function quantiteValide(?float $q): bool
    {
        return $q !== null && $q >= 0 && $q <= 100000 && floor($q) == $q;
    }

    private function cle(mixed $titre): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::ascii(mb_strtolower($this->texte($titre))));
    }

    private function normaliser(string $texte): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::ascii(mb_strtolower($texte)));
    }

    private function normaliserCode(string $code): string
    {
        return ltrim(preg_replace('/\D/', '', $code), '0');
    }
}
