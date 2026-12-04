<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicAnalyticsController;
Route::middleware(['auth','role:Principal|Super Admin|Teacher',\App\Http\Middleware\AcademicOversightPermission::class.':analytics'])->get('/teacher/academic-analytics',[AcademicAnalyticsController::class,'index'])->name('teacher.academic-analytics.index');
