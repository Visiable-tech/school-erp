<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicActivityMonitoringController;
Route::middleware(['auth','role:Teacher|Super Admin'])->get('/teacher/activity-monitoring/{kind}',[AcademicActivityMonitoringController::class,'index'])->whereIn('kind',['attendance','homework','classwork','notices'])->name('teacher.activity-monitoring.index');
