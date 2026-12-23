<?php

namespace App\JobSources;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ArbeitnowSource implements JobSource
{
    public function name(): string
    {
        return 'arbeitnow';
    }

    public function search(string $keyword, string $location, int $radius): array
    {
        $found = [];
        $maxPages = (int) config('services.arbeitnow.max_pages');

        for ($page = 1; $page <= $maxPages; $page++) {
            $response = Http::get(config('services.arbeitnow.url'), ['page' => $page]);

            if ($response->failed()) {
                throw new RuntimeException('Arbeitnow: HTTP ' . $response->status());
            }

            $jobs = $response->json('data', []);

            if ($jobs === []) {
                break; // no more pages
            }

            foreach ($jobs as $job) {
                if ($this->matches($job, $keyword, $location)) {
                    $found[] = $this->toFoundJob($job);
                }
            }
        }

        return $found;
    }

    /** Arbeitnow has no search, so we filter ourselves */
    private function matches(array $job, string $keyword, string $location): bool
    {
        $text = ($job['title'] ?? '') . ' ' . implode(' ', $job['tags'] ?? []);
        $matchesKeyword = Str::contains($text, $keyword, ignoreCase: true);

        $isRemote = (bool) ($job['remote'] ?? false);
        $matchesLocation = Str::contains($job['location'] ?? '', $location, ignoreCase: true);

        return $matchesKeyword && ($isRemote || $matchesLocation);
    }

    private function toFoundJob(array $job): FoundJob
    {
        return new FoundJob(
            externalId: $job['slug'],
            title: $job['title'] ?? 'Untitled',
            company: $job['company_name'] ?? null,
            city: $job['location'] ?? null,
            remote: (bool) ($job['remote'] ?? false),
            url: $job['url'] ?? null,
            publishedAt: isset($job['created_at'])
                ? Carbon::createFromTimestamp($job['created_at'])->toDateString()
                : null,
        );
    }
}
