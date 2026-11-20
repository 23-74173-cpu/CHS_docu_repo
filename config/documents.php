<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Document uploads
    |--------------------------------------------------------------------------
    |
    | Files are stored on the dedicated private `documents` disk
    | (storage/app/private/documents) and served only through a
    | policy-checked controller. Never exposed via public URLs.
    |
    */

    // Maximum upload size in kilobytes (validated in-app).
    'max_kb' => (int) env('DOCUMENTS_MAX_KB', 20480),

    // Maximum number of files per ZIP archive (prevents unbounded aggregation).
    'max_zip_files' => (int) env('DOCUMENTS_MAX_ZIP_FILES', 500),

    // Maximum total bytes per ZIP archive (prevents memory exhaustion, default ~500MB).
    'max_zip_bytes' => (int) env('DOCUMENTS_MAX_ZIP_BYTES', 524288000),

    // Default share lifetime in days for request approvals, offer accepts,
    // and admin sends. Null/expired handling: shares with no expires_at
    // never expire; expired shares grant no access.
    'share_expiry_days' => (int) env('DOCUMENTS_SHARE_EXPIRY_DAYS', 7),

    // Allowed file extensions (lowercase, without dot).
    'allowed_extensions' => [
        'pdf',
        'doc', 'docx',
        'xls', 'xlsx',
        'ppt', 'pptx',
        'csv', 'txt',
        'png', 'jpg', 'jpeg', 'webp',
        'zip',
    ],

    // Extensions that are always rejected, even if added above.
    'blocked_extensions' => [
        'php', 'phtml', 'phar', 'exe', 'sh', 'bash', 'bat', 'cmd', 'com',
        'msi', 'js', 'mjs', 'html', 'htm', 'svg', 'jar', 'py', 'rb', 'pl',
    ],

    // Expected real (server-detected) MIME types per extension.
    'mime_map' => [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip'],
    ],
];
