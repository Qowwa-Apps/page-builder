<?php

use Illuminate\Support\Facades\Route;
use Qowwa\PageBuilder\Http\Controllers\ShowPageController;

if (config('page-builder.route.enabled')) {
    Route::middleware(config('page-builder.route.middleware'))
        ->prefix(config('page-builder.route.prefix'))
        ->get('{slug}', ShowPageController::class)
        ->where('slug', '[A-Za-z0-9\-_/]+')
        ->name('page-builder.show');
}
