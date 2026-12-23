<?php

namespace App\JobSources;

interface JobSource
{
    /** Short name, stored in the "source" column */
    public function name(): string;

    /** @return FoundJob[] */
    public function search(string $keyword, string $location, int $radius): array;
}
