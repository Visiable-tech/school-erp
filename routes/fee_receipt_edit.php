<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FeeReceiptController;

// Replaces the obsolete edit-details endpoint.
Route::post('/fees/receipts/{feeReceipt}/correct', [FeeReceiptController::class, 'correct'])
    ->middleware(['auth', 'permission:fee-collection.create', 'permission:fee-collection.view'])
    ->name('fee-receipts.correct');
