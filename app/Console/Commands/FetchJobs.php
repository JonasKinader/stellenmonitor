<?php

namespace App\Console\Commands;

use App\JobSources\JobSource;
use App\Models\JobListing;
use Illuminate\Console\Command;
use Throwable;

class FetchJobs extends Command
{
    protected $signature = 'jobs:fetch {was=Softwareentwickler} {wo=73463} {--umkreis=50}';
    protected $description = 'Holt Stellen von allen Plattformen und speichert neue';

    public function handle(): int
    {
        /** @var JobSource $source */
        foreach (app()->tagged('job-sources') as $source) {
            try {
                $jobs = $source->search(
                    $this->argument('was'),
                    $this->argument('wo'),
                    (int) $this->option('umkreis'),
                );
            } catch (Throwable $e) {
                $this->error($source->name() . ': ' . $e->getMessage());
                continue; // eine Plattform kaputt? Die anderen laufen weiter
            }

            $neu = 0;

            foreach ($jobs as $job) {
                $listing = JobListing::updateOrCreate(
                    ['source' => $source->name(), 'external_id' => $job->externalId],
                    [
                        'title' => $job->title,
                        'company' => $job->company,
                        'city' => $job->city,
                        'postal_code' => $job->postalCode,
                        'distance_km' => $job->distanceKm,
                        'remote' => $job->remote,
                        'url' => $job->url,
                        'published_at' => $job->publishedAt,
                    ]
                );

                if ($listing->wasRecentlyCreated) {
                    $neu++;
                }
            }

            $this->info($source->name() . ': ' . count($jobs) . ' geprüft, ' . $neu . ' neu');
        }

        return self::SUCCESS;
    }
}
