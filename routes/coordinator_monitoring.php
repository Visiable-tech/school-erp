<?php
use App\Http\Controllers\CoordinatorMonitoringController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','role:Teacher',\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-dashboard.view'])->get('teacher/coordinator-monitoring',[CoordinatorMonitoringController::class,'index'])->name('teacher.coordinator-monitoring.dashboard');
