<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\IssueController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:api-read')->group(function (): void {
        Route::get('issues', [IssueController::class, 'index']);
        Route::get('issues/{id}', [IssueController::class, 'show'])->whereNumber('id');
    });

    Route::middleware(['throttle:api-write', 'idempotency'])->group(function (): void {
        Route::post('issues', [IssueController::class, 'store']);
        Route::patch('issues/{id}', [IssueController::class, 'update'])->whereNumber('id');
    });
});
