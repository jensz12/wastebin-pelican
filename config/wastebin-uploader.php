<?php

return [
    // Base URL of the wastebin instance, without a trailing slash.
    'url' => env('WASTEBIN_UPLOADER_URL', 'https://pastebin.jens.ninja'),

    // Seconds until the paste expires. 0 means it never expires.
    'expires' => (int) env('WASTEBIN_UPLOADER_EXPIRES', 604800),

    // Delete the paste after it has been opened once.
    'burn_after_reading' => (bool) env('WASTEBIN_UPLOADER_BURN_AFTER_READING', false),
];
