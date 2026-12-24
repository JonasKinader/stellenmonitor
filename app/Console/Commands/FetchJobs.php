<?php

namespace App\Console\Commands;

use App\JobSources\JobSource;
use App\Models\JobListing;
use Illuminate\Console\Command;
use Throwable;

class FetchJobs extends Command
{
    protected $signature = 'jobs:fetch {keyword=Softwareentwickler} {location=73463} {--radius=50}';
    protected $description = 'Fetch jobs from all platforms and store new ones';

    public function handle(): int
    {
        /** @var JobSource $source */
        foreach (app()->tagged('job-sources') as $source) {
            try {
                $jobs = $source->search(
                    $this->argument('keyword'),
                    $this->argument('location'),
                    (int) $this->option('radius'),
                );
            } catch (Throwable $e) {
                $this->error($source->name() . ': ' . $e->getMessage());
                continue; // one platform failing should not stop the others
            }

            $newCount = 0;

            foreach ($jobs as $job) {
                $listing = JobListing::updateOrCreate(
                    ['source' => $source->name(), 'external_id' => $job->externalId],
                    [
                        'title' => $job->title,
                        'company' => $job->company,
                        'city' => $job->city,
                        'postal_code' => $job->postalCode,
                        'distance_km' => $job->distanceKm,
                        'work_mode' => $job->workMode,
                        'url' => $job->url,
                        'published_at' => $job->publishedAt,
                    ]
                );

                if ($listing->wasRecentlyCreated) {
                    $newCount++;
                }
            }

            $this->info($source->name() . ': ' . count($jobs) . ' checked, ' . $newCount . ' new');
        }

        return self::SUCCESS;
    }
}
