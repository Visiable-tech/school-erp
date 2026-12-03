<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicAnalyticsController;
Route::middleware(['auth','role:Principal|Super Admin|Teacher'])->get('/teacher/academic-analytics',[AcademicAnalyticsController::class,'index'])->name('teacher.academic-analytics.index');
