<?php

use Illuminate\Support\Facades\Route;
use App\Services\SecureIdService;


Route::get('/test-secure-id', function (SecureIdService $secureIdService) {
    $secureId = $secureIdService->encode(15);

    return response()->json([
        'original_id' => 15,
        'secure_id' => $secureId,
        'decoded_id' => $secureIdService->decode($secureId),
    ]);
});