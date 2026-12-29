<?php

namespace App\Console\Commands;

use App\Models\JobListing;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FetchAllJobs extends Command
{
    protected $signature = 'jobs:fetch-all';

    protected $description = 'Run jobs:fetch for every configured keyword';

    public function handle(): int
    {
        $startedAt = now();

        foreach (config('jobsearch.keywords') as $keyword) {
            $this->call('jobs:fetch', [
                'keyword' => $keyword,
                'location' => config('jobsearch.location'),
                '--radius' => config('jobsearch.radius'),
            ]);
        }

        // Jobs created during this run are the new ones
        $newJobs = JobListing::query()
            ->where('created_at', '>=', $startedAt)
            ->get();

        // Stored as a string: the cache only allows plain values, no objects
        Cache::forever('jobs.last_fetch', [
            'at' => $startedAt->toIso8601String(),
            'new' => $newJobs->count(),
        ]);

        if ($newJobs->isNotEmpty()) {
            $this->notifyTelegram($newJobs);
        }

        $this->info("Done, {$newJobs->count()} new jobs.");

        return self::SUCCESS;
    }

    private function notifyTelegram(Collection $newJobs): void
    {
        $token = config('services.telegram.token');
        $chatId = config('services.telegram.chat_id');

        // Not configured: skip silently, e.g. on a dev machine
        if (! $token || ! $chatId) {
            return;
        }

        $lines = $newJobs
            ->take(5)
            ->map(fn (JobListing $job) => "• {$job->title} ({$job->company})")
            ->implode("\n");

        $text = "{$newJobs->count()} neue Stellen gefunden:\n\n{$lines}";

        if ($newJobs->count() > 5) {
            $text .= "\n… und " . ($newJobs->count() - 5) . ' weitere';
        }

        $text .= "\n\n" . config('app.url');

        $response = Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $text,
        ]);

        if ($response->failed()) {
            $this->warn('Telegram: HTTP ' . $response->status());
        }
    }
}
