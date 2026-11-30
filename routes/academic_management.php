<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicManagementController;
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('academic-management')->name('academic-management.')->group(function(){
 Route::get('/',[AcademicManagementController::class,'index'])->name('dashboard');
 Route::get('/{page}',[AcademicManagementController::class,'workspace'])->name('workspace');
});
