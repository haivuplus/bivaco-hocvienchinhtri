<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

// Artisan::call('storage:link');
// Artisan::call('optimize:clear');



Route::get('/', function () {
    return "Hello world!";
});



Route::get('/lang-js/{locale}', function ($locale) {
    $path = resource_path("lang/{$locale}.json");

    if (! File::exists($path)) {
        abort(404);
    }

    $json = File::get($path);

    return response("window.i18n = {$json};", 200)
        ->header('Content-Type', 'application/javascript')
        ->header('Cache-Control', 'public, max-age=31536000'); // Cache for 1 year
});
