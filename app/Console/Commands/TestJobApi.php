<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestJobApi extends Command
{
    protected $signature = 'jobs:test {was=Softwareentwickler} {wo=73463}';
    protected $description = 'Testabfrage an die Jobsuche-API der Arbeitsagentur';

    public function handle(): int
    {
        $response = Http::withHeaders([
                'X-API-Key' => config('services.arbeitsagentur.key'),
            ])
            ->get(config('services.arbeitsagentur.url') . '/pc/v6/jobs', [
                'was' => $this->argument('was'),
                'wo' => $this->argument('wo'),
                'umkreis' => 50,
                'size' => 10,
            ]);

        if ($response->failed()) {
            $this->error('Fehler: HTTP ' . $response->status());
            return self::FAILURE;
        }

        $this->info('Treffer gesamt: ' . $response->json('maxErgebnisse'));

        $jobs = $response->json('ergebnisliste', []);
        $this->info('Anzahl Stellen: ' . count($jobs));

        foreach ($jobs as $job) {
            $this->line($job['stellenangebotsTitel'] ?? '?');
        }

        dd($jobs[0] ?? 'keine Treffer');

        return self::SUCCESS;
    }
}
