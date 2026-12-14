<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FeeReceiptEditController;

// Replaces the obsolete edit-details endpoint.
Route::post('/fees/receipts/{feeReceipt}/correct', [FeeReceiptEditController::class, 'update'])
    ->middleware(['auth', 'permission:fee-collection.create', 'permission:fee-collection.view'])
    ->name('fee-receipts.correct');
