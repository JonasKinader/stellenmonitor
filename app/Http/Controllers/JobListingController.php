<?php

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Enums\WorkMode;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobListingController extends Controller
{
    public function index(Request $request): View
    {
        $jobs = JobListing::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('title', 'like', '%' . $request->q . '%')
                        ->orWhere('company', 'like', '%' . $request->q . '%');
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->source))
            ->when($request->filled('work_mode'), fn ($query) => $query->where('work_mode', $request->work_mode))
            ->when($request->boolean('junior'), fn ($query) => $query->where('title', 'like', '%junior%'))
            ->orderByDesc('published_at')
            ->paginate(25)
            ->withQueryString();

        $counts = JobListing::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $selected = $request->filled('job')
            ? JobListing::find($request->job)
            : $jobs->first();

        return view('jobs.index', [
            'jobs' => $jobs,
            'counts' => $counts,
            'total' => $counts->sum(),
            'selected' => $selected,
            'statuses' => JobStatus::cases(),
            'sources' => JobListing::query()->distinct()->pluck('source'),
            'workModes' => WorkMode::cases(),
            'juniorCount' => JobListing::query()->where('title', 'like', '%junior%')->count(),
            'lastFetch' => Cache::get('jobs.last_fetch'),
        ]);
    }

    public function updateStatus(Request $request, JobListing $jobListing): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(JobStatus::class)],
        ]);

        $jobListing->update($validated);

        return back();
    }

    public function refresh(): RedirectResponse
    {
        // Runs after the response is sent, so the page does not wait for all searches
        dispatch(fn () => Artisan::call('jobs:fetch-all'))->afterResponse();

        return back()->with('status', 'Abruf läuft. Lade die Seite in etwa einer Minute neu.');
    }
}
