<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PrescriptionReader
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
            'type' => 'OBJECT',
            'properties' => [
                'ordonnance' => ['type' => 'BOOLEAN'],
                'medicaments' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nom'       => ['type' => 'STRING'],
                            'dosage'    => ['type' => 'STRING', 'nullable' => true],
                            'forme'     => ['type' => 'STRING', 'nullable' => true],
                            'quantite'  => ['type' => 'INTEGER', 'nullable' => true],
                            'posologie' => ['type' => 'STRING', 'nullable' => true],
                            'duree'     => ['type' => 'STRING', 'nullable' => true],
                            'confiance' => ['type' => 'STRING', 'enum' => ['haute', 'moyenne', 'faible']],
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
        $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->timeout(60)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'
                . config('services.gemini.model') . ':generateContent', [
                'contents' => [[
                    'parts' => [
                        ['inline_data' => [
                            'mime_type' => $mime,
                            'data' => base64_encode(file_get_contents($absolutePath)),
                        ]],
                        ['text' => self::PROMPT],
                    ],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema'   => $this->schema(),
                    'temperature'      => 0,
                ],
            ])->throw();

        $text = $response->json('candidates.0.content.parts.0.text');
        return json_decode($text, true) ?? ['ordonnance' => false, 'medicaments' => []];
    }
}