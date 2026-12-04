<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIStatusException;
use RuntimeException;

/**
 * Lit une photo d'ordonnance avec Claude (vision) et renvoie les médicaments
 * en JSON structuré. La clé API vient de backend/.env (ANTHROPIC_API_KEY),
 * jamais du frontend.
 */
class ClaudeReader
{
    private const PROMPT = <<<TXT
Tu transcris une ordonnance médicale rédigée en français (Brazzaville, Congo).
Règles strictes :
- Liste uniquement les médicaments prescrits, dans l'ordre de l'ordonnance.
- Recopie le nom tel qu'il est écrit. Ne le corrige pas et ne le remplace pas par un autre médicament.
- Si un mot est illisible ou incertain, mets confiance "faible" plutôt que de deviner ; si tu ne peux pas lire le nom du tout, n'ajoute pas la ligne.
- Une information absente (dosage, durée...) vaut null.
- quantite = nombre de boîtes / flacons à délivrer s'il est indiqué, sinon null.
- N'inclus aucune information personnelle (nom du patient, du médecin, adresse, téléphone).
- Si l'image n'est pas une ordonnance, renvoie ordonnance = false et une liste vide.
TXT;

    /** Types MIME acceptés par l'API pour les images */
    private const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * @return array{ordonnance: bool, medicaments: array<int, array<string, mixed>>}
     */
    public function read(string $absolutePath, string $mime): array
    {
        if (! in_array($mime, self::MIMES, true)) {
            throw new RuntimeException("Format d'image non pris en charge : {$mime}");
        }

        $client = new Client(apiKey: config('services.anthropic.key'));

        try {
            $message = $client->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: 16000,
                // Si le modèle décline la demande, le serveur réessaie sur un modèle de repli
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
                // "medium" : bon équilibre pour l'écriture manuscrite ("low" = moins cher, moins précis)
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema()],
                ],
                messages: [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'image', 'source' => [
                            'type' => 'base64',
                            'mediaType' => $mime,
                            'data' => base64_encode(file_get_contents($absolutePath)),
                        ]],
                        ['type' => 'text', 'text' => self::PROMPT],
                    ],
                ]],
            );
        } catch (APIStatusException $e) {
            // Ne jamais renvoyer le détail brut au client (peut contenir des infos techniques)
            // Détail pour le journal serveur uniquement (le contrôleur ne le renvoie pas au client)
            $detail = preg_replace('/sk-ant-[A-Za-z0-9_-]+/', 'sk-ant-***', mb_substr($e->getMessage(), 0, 300));
            throw new RuntimeException('Claude indisponible : ' . ($e->type?->value ?? 'erreur API') . ' - ' . $detail, 0, $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Lecture refusée par le modèle.');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                if (is_array($data)) {
                    return $data;
                }
            }
        }

        throw new RuntimeException('Réponse de Claude illisible.');
    }

    /** Schéma JSON imposé à la réponse (sortie structurée) */
    private function schema(): array
    {
        $texteOuNull = ['type' => ['string', 'null']];

        return [
            'type' => 'object',
            'properties' => [
                'ordonnance' => ['type' => 'boolean'],
                'medicaments' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'nom'       => ['type' => 'string'],
                            'dosage'    => $texteOuNull,
                            'forme'     => $texteOuNull,
                            'quantite'  => ['type' => ['integer', 'null']],
                            'posologie' => $texteOuNull,
                            'duree'     => $texteOuNull,
                            'confiance' => ['type' => 'string', 'enum' => ['haute', 'moyenne', 'faible']],
                        ],
                        'required' => ['nom', 'dosage', 'forme', 'quantite', 'posologie', 'duree', 'confiance'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['ordonnance', 'medicaments'],
            'additionalProperties' => false,
        ];
    }
}
