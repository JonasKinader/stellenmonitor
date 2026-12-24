<?php

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Enums\WorkMode;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            ->orderByDesc('published_at')
            ->paginate(25)
            ->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'statuses' => JobStatus::cases(),
            'sources' => JobListing::query()->distinct()->pluck('source'),
            'workModes' => WorkMode::cases(),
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
}
