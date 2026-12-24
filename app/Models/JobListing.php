<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Enums\WorkMode;
use Illuminate\Database\Eloquent\Model;

class JobListing extends Model
{
    protected $fillable = [
            'source', 'external_id', 'title', 'company', 'city',
            'postal_code', 'distance_km', 'work_mode', 'url', 'published_at', 'status',
        ];

        protected $casts = [
            'work_mode' => WorkMode::class,
            'published_at' => 'date',
            'status' => JobStatus::class,
        ];
}
