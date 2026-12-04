<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TeacherAcademicPlanningController as C;
Route::middleware(['auth','role:Teacher|Super Admin'])->prefix('teacher/academic-planning')->name('teacher.academic-planning.')->group(function(){
 Route::get('/monitor',[C::class,'monitor'])->name('monitor');
 Route::middleware('role:Teacher')->group(function(){
 Route::get('/',[C::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-planning.view')->name('index');
 Route::post('/topics',[C::class,'topic'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-planning.save')->name('topic');
 Route::post('/topics/{id}',[C::class,'topic'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-planning.save')->name('topic.update');
 Route::post('/lessons',[C::class,'lesson'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-planning.save')->name('lesson');
 Route::post('/lessons/{id}',[C::class,'lesson'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-planning.save')->name('lesson.update');
 });
});
