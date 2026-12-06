<?php

return [

    /*
    | "db"  : membaca langsung database Data Center lewat koneksi "datacenter".
    | "api" : membaca lewat REST API Data Center (token Sanctum), dipakai bila
    |         Data Center berada di server lain.
    */
    'mode' => env('DATACENTER_MODE', 'db'),

    'connection' => 'datacenter',

    'storage_path' => env('DATACENTER_STORAGE_PATH'),

    'api' => [
        'url' => rtrim((string) env('DATACENTER_API_URL', 'http://localhost/api/v1'), '/'),
        'token' => env('DATACENTER_API_TOKEN'),
        'timeout' => (int) env('DATACENTER_API_TIMEOUT', 10),
    ],

    /* Lama (detik) profil sekolah & tahun ajaran disimpan di cache. */
    'cache_ttl' => (int) env('DATACENTER_CACHE_TTL', 300),
];
