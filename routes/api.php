<?php

use App\Http\Controllers\Api\V1\ListingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/listings', [ListingController::class, 'index']);
    Route::post('/listings/ai-search', [ListingController::class, 'aiSearch']);
});
