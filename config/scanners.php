<?php

return [
    'distribution_mode' => env('SCANNER_DISTRIBUTION_MODE', 'auto'),
    'metaeditor_path' => env('SCANNER_METAEDITOR_PATH'),
    // Compile mode only: how long a freshly built scanner's licence lasts.
    'license_valid_days' => (int) env('SCANNER_LICENSE_VALID_DAYS', 365),
    'compile_timeout_seconds' => (int) env('SCANNER_COMPILE_TIMEOUT_SECONDS', 60),
    'precompiled_disk' => env('SCANNER_PRECOMPILED_DISK', 'public'),
    'precompiled_directory' => env('SCANNER_PRECOMPILED_DIRECTORY', 'scanners-bin'),
];
