<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicProgressMonitoringController;
Route::middleware(['auth','role:Teacher|Super Admin'])->get('/teacher/progress-monitoring/{kind}',[AcademicProgressMonitoringController::class,'index'])->whereIn('kind',['assessments','performance'])->name('teacher.progress-monitoring.index');
