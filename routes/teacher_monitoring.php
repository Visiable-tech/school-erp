<?php
use App\Http\Controllers\TeacherMonitoringController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','role:Super Admin',\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-teacher-monitoring.view'])->prefix('teacher/monitoring')->name('teacher.monitoring.')->group(function(){
 Route::get('/',[TeacherMonitoringController::class,'index'])->name('dashboard');
});
