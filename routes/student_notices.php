<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TeacherStudentNoticeController as C;
Route::middleware(['auth','role:Teacher|Admin|Super Admin'])->prefix('teacher/student-notices')->name('teacher.student-notices.')->group(function(){
 Route::get('/',[C::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.view')->name('index');
 Route::get('/create',[C::class,'create'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.create')->name('create');
 Route::get('/recipients',[C::class,'recipients'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.create')->name('recipients');
 Route::post('/',[C::class,'store'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.create')->name('store');
 Route::get('/{id}',[C::class,'show'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.view')->name('show');
 Route::post('/{id}/publish',[C::class,'publish'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.publish')->name('publish');
 Route::post('/{id}/withdraw',[C::class,'withdraw'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.withdraw')->name('withdraw');
 Route::get('/{id}/attachment/{file}',[C::class,'download'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-notice.view')->name('download');
});
