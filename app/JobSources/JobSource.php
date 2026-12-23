<?php

namespace App\JobSources;

interface JobSource
{
    /** Kurzer Name, landet in der Spalte "source" */
    public function name(): string;

    /** @return FoundJob[] */
    public function search(string $was, string $wo, int $umkreis): array;
}
