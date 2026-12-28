<?php

namespace App\JobSources;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use App\Enums\WorkMode;

class ArbeitsagenturSource implements JobSource
{
    public function name(): string
    {
        return 'arbeitsagentur';
    }

    public function search(string $keyword, string $location, int $radius): array
    {
        $response = Http::withHeaders([
                'X-API-Key' => config('services.arbeitsagentur.key'),
            ])
            ->get(config('services.arbeitsagentur.url') . '/pc/v6/jobs', [
                'was' => $keyword,
                'wo' => $location,
                'umkreis' => $radius,
                'size' => 50,
                'angebotsart' => 1, // 1 = job, 4 = apprenticeship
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
        $address = $job['stellenlokationen'][0]['adresse'] ?? [];
        $title = $job['stellenangebotsTitel'] ?? 'Untitled';

        $fallback = ($job['homeofficemoeglich'] ?? false) ? WorkMode::HomeOffice : WorkMode::OnSite;

        return new FoundJob(
            externalId: $job['referenznummer'],
            title: $title,
            company: $job['firma'] ?? null,
            city: $address['ort'] ?? null,
            postalCode: $address['plz'] ?? null,
            distanceKm: $job['entfernung'] ?? null,
            workMode: WorkMode::detect($title, $fallback),
            url: 'https://www.arbeitsagentur.de/jobsuche/jobdetail/' . $job['referenznummer'],
            publishedAt: $job['datumErsteVeroeffentlichung'] ?? null,
        );
    }
}
