<?php
return [
    'root' => storage_path('app/private/inudi'),
    'max_file_kb' => 20480,
    'max_batch_bytes' => 60 * 1024 * 1024,
    'max_files_per_batch' => 5,
    'max_files_per_merit' => 12,
    'max_user_bytes' => 5 * 1024 * 1024 * 1024,
    'scan_local' => env('INUDI_SCAN_LOCAL',false),
    'clamav_socket' => env('INUDI_CLAMAV_SOCKET','unix:///run/clamav/clamd.ctl'),
];
