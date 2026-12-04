<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HrDashboardController;
Route::middleware(['auth'])->get('/hr-payroll/dashboard',[HrDashboardController::class,'index'])->name('hr-payroll.dashboard');
