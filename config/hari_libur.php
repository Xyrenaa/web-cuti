<?php
return [
    'api_url'            => env('HARI_LIBUR_API_URL', 'https://api-hari-libur.com/api'),
    'timeout'            => 10,
    'cuti_bersama_libur' => (bool) env('HARI_LIBUR_CUTI_BERSAMA', true),
];