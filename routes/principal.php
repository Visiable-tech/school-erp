<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PrincipalDashboardController;
Route::middleware(['auth','role:Principal|Super Admin',\App\Http\Middleware\AcademicOversightPermission::class.':principal-dashboard.view'])->get('/principal/dashboard',[PrincipalDashboardController::class,'index'])->name('principal.dashboard');
