<?php

use App\Http\Controllers\Api\PublicChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:30,1')->group(function () {
    Route::post('public/chat', [PublicChatController::class, 'store']);
});
