<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicTeacherTaskController as C;
Route::middleware(['auth','role:Teacher|Super Admin'])->prefix('teacher/academic-tasks')->name('teacher.academic-tasks.')->group(function(){
 Route::get('/',[C::class,'index'])->name('index');
 Route::post('/',[C::class,'store'])->name('store');
 Route::post('/{id}/respond',[C::class,'respond'])->whereNumber('id')->name('respond');
 Route::post('/{id}/manage',[C::class,'manage'])->whereNumber('id')->name('manage');
 Route::get('/reports',[C::class,'reports'])->name('reports');
});
