<?php

namespace App\Console\Commands;

use App\Services\PrescriptionReader;
use Illuminate\Console\Command;

class TestOrdonnance extends Command
{
    protected $signature = 'ordonnance:test {chemin : Chemin de l\'image} {--moteur=gemini : gemini ou claude}';

    protected $description = 'Teste la lecture d\'une ordonnance par l\'IA';

    public function handle(PrescriptionReader $gemini): int
    {
        $chemin = $this->argument('chemin');

        if (!file_exists($chemin)) {
            $this->error("Fichier introuvable : $chemin");
            return self::FAILURE;
        }

        $reader = $this->option('moteur') === 'claude'
            ? app(\App\Services\ClaudeReader::class)
            : $gemini;

        $mime = mime_content_type($chemin);
        $debut = microtime(true);
        $resultat = $reader->read($chemin, $mime);
        $duree = round(microtime(true) - $debut, 1);

        $this->line(json_encode($resultat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Temps de traitement : {$duree} s");

        return self::SUCCESS;
    }
}