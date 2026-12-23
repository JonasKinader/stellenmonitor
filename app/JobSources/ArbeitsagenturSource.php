<?php

namespace App\JobSources;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ArbeitsagenturSource implements JobSource
{
    public function name(): string
    {
        return 'arbeitsagentur';
    }

    public function search(string $was, string $wo, int $umkreis): array
    {
        $response = Http::withHeaders([
                'X-API-Key' => config('services.arbeitsagentur.key'),
            ])
            ->get(config('services.arbeitsagentur.url') . '/pc/v6/jobs', [
                'was' => $was,
                'wo' => $wo,
                'umkreis' => $umkreis,
                'size' => 50,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Arbeitsagentur: HTTP ' . $response->status());
        }

        return array_map(
            fn (array $job) => $this->toFoundJob($job),
            $response->json('ergebnisliste', [])
        );
    }

    private function toFoundJob(array $job): FoundJob
    {
        $adresse = $job['stellenlokationen'][0]['adresse'] ?? [];

        return new FoundJob(
            externalId: $job['referenznummer'],
            title: $job['stellenangebotsTitel'] ?? 'ohne Titel',
            company: $job['firma'] ?? null,
            city: $adresse['ort'] ?? null,
            postalCode: $adresse['plz'] ?? null,
            distanceKm: $job['entfernung'] ?? null,
            remote: $job['homeofficemoeglich'] ?? false,
            url: 'https://www.arbeitsagentur.de/jobsuche/jobdetail/' . $job['referenznummer'],
            publishedAt: $job['datumErsteVeroeffentlichung'] ?? null,
        );
    }
}
