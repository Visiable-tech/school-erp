<?php
use App\Http\Controllers\AcademicCoordinatorController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','role:Super Admin'])->prefix('teacher/coordinators')->name('teacher.coordinators.')->group(function(){
 Route::get('/',[AcademicCoordinatorController::class,'index'])->name('index');
 Route::post('/',[AcademicCoordinatorController::class,'store'])->name('store');
 Route::post('/{id}/status',[AcademicCoordinatorController::class,'status'])->whereNumber('id')->name('status');
});
Route::middleware(['auth','role:Teacher|Super Admin'])->get('teacher/coordinator-scope',[AcademicCoordinatorController::class,'scope'])->name('teacher.coordinators.scope');
