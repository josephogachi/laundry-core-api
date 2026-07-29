<?php
return [
    'paths' => ['*'], // Applies CORS to EVERY route, not just api/*
    'allowed_methods' => ['*'], // Allows GET, POST, OPTIONS, etc.
    'allowed_origins' => ['*'], // Accepts requests from ANY frontend
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];