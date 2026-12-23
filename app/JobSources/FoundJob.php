<?php

namespace App\JobSources;

final readonly class FoundJob
{
    public function __construct(
        public string $externalId,
        public string $title,
        public ?string $company = null,
        public ?string $city = null,
        public ?string $postalCode = null,
        public ?int $distanceKm = null,
        public bool $remote = false,
        public ?string $url = null,
        public ?string $publishedAt = null,
    ) {}
}
