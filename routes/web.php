<?php

use App\Http\Controllers\JobListingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [JobListingController::class, 'index'])->name('jobs.index');
Route::patch('/jobs/{jobListing}/status', [JobListingController::class, 'updateStatus'])->name('jobs.status');
Route::post('/jobs/refresh', [JobListingController::class, 'refresh'])->name('jobs.refresh');
