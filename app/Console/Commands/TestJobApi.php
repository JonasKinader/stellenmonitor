<?php

namespace App\Console\Commands;

namespace App\Console\Commands;

use App\Models\JobListing;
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
                'size' => 50,
            ]);

        if ($response->failed()) {
            $this->error('Fehler: HTTP ' . $response->status());
            return self::FAILURE;
        }

        $this->info('Treffer gesamt: ' . $response->json('maxErgebnisse'));

        $jobs = $response->json('ergebnisliste', []);
        $neu = 0;

        foreach ($jobs as $job) {
            $adresse = $job['stellenlokationen'][0]['adresse'] ?? [];

            $listing = JobListing::updateOrCreate(
                ['source' => 'arbeitsagentur', 'external_id' => $job['referenznummer']],
                [
                    'title' => $job['stellenangebotsTitel'] ?? 'ohne Titel',
                    'company' => $job['firma'] ?? null,
                    'city' => $adresse['ort'] ?? null,
                    'postal_code' => $adresse['plz'] ?? null,
                    'distance_km' => $job['entfernung'] ?? null,
                    'remote' => $job['homeofficemoeglich'] ?? false,
                    'url' => 'https://www.arbeitsagentur.de/jobsuche/jobdetail/' . $job['referenznummer'],
                    'published_at' => $job['datumErsteVeroeffentlichung'] ?? null,
                ]
            );

            if ($listing->wasRecentlyCreated) {
                $neu++;
            }
        }

        $this->info(count($jobs) . ' Stellen geprüft, davon ' . $neu . ' neu.');

        return self::SUCCESS;
    }
}
