<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OnDemandFeeController;
Route::post('/fees/on-demand', [OnDemandFeeController::class,'store'])
    ->middleware(['auth','permission:fee-collection.create'])->name('fee-receipts.on-demand');
