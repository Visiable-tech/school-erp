<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentFeeOverrideController;
Route::middleware(['auth','role:Super Admin|Accounts|Accountant'])->prefix('student-fee-overrides')->name('student-fee-overrides.')->group(function(){
 Route::get('/',[StudentFeeOverrideController::class,'index'])->name('index');
 Route::get('/search',[StudentFeeOverrideController::class,'search'])->name('search');
 Route::post('/{id}',[StudentFeeOverrideController::class,'store'])->whereNumber('id')->name('store');
});
