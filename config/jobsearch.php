<?php

return [
    // Comma separated lists, every keyword is a separate search
    'keywords' => array_map('trim', explode(',', env('JOB_SEARCH_KEYWORDS', 'Softwareentwickler,Developer'))),
    'times' => array_map('trim', explode(',', env('JOB_SEARCH_TIMES', '07:00,12:00'))),
    'location' => env('JOB_SEARCH_LOCATION', '73463'),
    'radius' => (int) env('JOB_SEARCH_RADIUS', 50),
];
