<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HrDashboardController;
Route::middleware(['auth'])->get('/hr-payroll/dashboard',[HrDashboardController::class,'index'])->name('hr-payroll.dashboard');

Route::middleware(['auth'])->prefix('hr-payroll/gross-import')->group(function () {
    Route::get('/', [\App\Http\Controllers\GrossSalaryImportController::class,'index'])->name('hr-payroll.gross-import');
    Route::post('/preview', [\App\Http\Controllers\GrossSalaryImportController::class,'preview'])->name('hr-payroll.gross-import.preview');
    Route::post('/apply', [\App\Http\Controllers\GrossSalaryImportController::class,'apply'])->name('hr-payroll.gross-import.apply');
});
