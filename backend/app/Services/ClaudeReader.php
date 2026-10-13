<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ClaudeReader
{
    private const PROMPT = <<<TXT
Tu es un assistant qui transcrit des ordonnances médicales en français.
Règles strictes :
- Ne devine jamais : si un mot est illisible, mets null et confiance "faible".
- Ne corrige pas un nom de médicament de ta propre initiative.
- Ignore les informations personnelles (nom du patient, adresse).
- Si l'image n'est pas une ordonnance, renvoie ordonnance=false et une liste vide.
TXT;

    private function schema(): array
    {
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
                            'dosage'    => ['type' => ['string', 'null']],
                            'forme'     => ['type' => ['string', 'null']],
                            'quantite'  => ['type' => ['integer', 'null']],
                            'posologie' => ['type' => ['string', 'null']],
                            'duree'     => ['type' => ['string', 'null']],
                            'confiance' => ['type' => 'string', 'enum' => ['haute', 'moyenne', 'faible']],
                        ],
                        'required' => ['nom', 'confiance'],
                    ],
                ],
            ],
            'required' => ['ordonnance', 'medicaments'],
        ];
    }

    public function read(string $absolutePath, string $mime): array
    {
        $response = Http::withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->connectTimeout(15)
            ->timeout(120)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 2000,
                'tools' => [[
                    'name' => 'enregistrer_ordonnance',
                    'description' => "Enregistre le contenu lu sur l'ordonnance.",
                    'input_schema' => $this->schema(),
                ]],
                'tool_choice' => ['type' => 'tool', 'name' => 'enregistrer_ordonnance'],
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'image', 'source' => [
                            'type' => 'base64',
                            'media_type' => $mime,
                            'data' => base64_encode(file_get_contents($absolutePath)),
                        ]],
                        ['type' => 'text', 'text' => self::PROMPT],
                    ],
                ]],
            ]);

        if ($response->failed()) {
            throw new \RuntimeException(
                'Erreur API (' . $response->status() . ') : ' . $response->body()
            );
        }

        $bloc = collect($response->json('content'))->firstWhere('type', 'tool_use');

        return $bloc['input'] ?? ['ordonnance' => false, 'medicaments' => []];
    }
}