<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PrincipalDashboardController;
Route::middleware(['auth','role:Principal|Super Admin'])->get('/principal/dashboard',[PrincipalDashboardController::class,'index'])->name('principal.dashboard');
