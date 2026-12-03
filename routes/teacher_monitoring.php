<?php
use App\Http\Controllers\TeacherMonitoringController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','role:Super Admin'])->prefix('teacher/monitoring')->name('teacher.monitoring.')->group(function(){
 Route::get('/',[TeacherMonitoringController::class,'index'])->name('dashboard');
});
