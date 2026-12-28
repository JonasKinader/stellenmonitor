<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class FetchAllJobs extends Command
{
    protected $signature = 'jobs:fetch-all';

    protected $description = 'Run jobs:fetch for every configured keyword';

    public function handle(): int
    {
        foreach (config('jobsearch.keywords') as $keyword) {
            $this->call('jobs:fetch', [
                'keyword' => $keyword,
                'location' => config('jobsearch.location'),
                '--radius' => config('jobsearch.radius'),
            ]);
        }

        return self::SUCCESS;
    }
}
