<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DailyCashflowController;
Route::get('accounts/daily-cashflow',[DailyCashflowController::class,'index'])->middleware(['auth','permission:accounts.view','permission:accounts.reports.view'])->name('accounts.daily-cashflow');
