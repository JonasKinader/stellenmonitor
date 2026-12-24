<?php

namespace App\JobSources;
use App\Enums\WorkMode;

final readonly class FoundJob
{
    public function __construct(
        public string $externalId,
        public string $title,
        public ?string $company = null,
        public ?string $city = null,
        public ?string $postalCode = null,
        public ?int $distanceKm = null,
        public WorkMode $workMode = WorkMode::OnSite,
        public ?string $url = null,
        public ?string $publishedAt = null,
    ) {}
}
