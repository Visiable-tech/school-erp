<?php
use App\Http\Controllers\AcademicCoordinatorController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','role:Super Admin'])->prefix('teacher/coordinators')->name('teacher.coordinators.')->group(function(){
 Route::get('/',[AcademicCoordinatorController::class,'index'])->middleware(\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-management.view')->name('index');
 Route::post('/',[AcademicCoordinatorController::class,'store'])->middleware(\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-management.save')->name('store');
 Route::post('/{id}/status',[AcademicCoordinatorController::class,'status'])->whereNumber('id')->middleware(\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-management.status')->name('status');
});
Route::middleware(['auth','role:Teacher|Super Admin'])->get('teacher/coordinator-scope',[AcademicCoordinatorController::class,'scope'])->middleware(\App\Http\Middleware\AcademicOversightPermission::class.':academic-coordinator-scope.view')->name('teacher.coordinators.scope');
