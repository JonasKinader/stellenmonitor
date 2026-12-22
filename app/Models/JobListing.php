<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobListing extends Model
{
    protected $fillable = [
            'source', 'external_id', 'title', 'company', 'city',
            'postal_code', 'distance_km', 'remote', 'url', 'published_at', 'status',
        ];

        protected $casts = [
            'remote' => 'boolean',
            'published_at' => 'date',
        ];
}
