<?php

return [

    'disk' => env('CHAT_DISK', env('FILESYSTEM_DISK', 'local')),

    'max_file_kilobytes' => (int) env('CHAT_MAX_FILE_KB', 5120),

    'allowed_mimes' => [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
        'pdf',
        'txt',
        'zip',
        'doc',
        'docx',
    ],

    'messages_per_page' => (int) env('CHAT_MESSAGES_PER_PAGE', 20),

    'cache_ttl_seconds' => (int) env('CHAT_CACHE_TTL', 300),

];
