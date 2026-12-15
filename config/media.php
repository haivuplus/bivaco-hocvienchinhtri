<?php

return [
    'max_size'           => env('MEDIA_MAX_SIZE', 20480),
    'folder'             => env('MEDIA_FOLDER'),
    'to_webp'            => env('MEDIA_TO_WEBP', 1),
    'upload_url'         => env('MEDIA_UPLOAD_URL'),
    'api_key'            => env('MEDIA_API_KEY', ''),
    'image_extensions'   => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'pdf', 'ico', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'rar', 'ppt', 'pptx', 'mp4', 'mov', 'avi', 'webm', 'mkv', 'mp3', 'wav', 'ogg', 'm4a', 'aac'],
];
