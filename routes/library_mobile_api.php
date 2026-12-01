<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LibraryMobileController as C;
use App\Http\Controllers\Api\Teacher\TeacherMobileAccess;
foreach(['student'=>['student/library',['auth:sanctum']], 'teacher'=>['v1/teacher/library',['auth:sanctum',TeacherMobileAccess::class]]] as $type=>[$prefix,$middleware]){
 Route::prefix($prefix)->middleware($middleware)->name('api.'.$type.'.library.')->group(function()use($type){
 foreach(['catalogue','categories','loans','resources','activities'] as $method)Route::get($method,[C::class,$method])->name($method);
 Route::get('resources/{id}/download',[C::class,'download'])->whereNumber('id')->name('download');
 if($type==='student'){Route::get('reservations',[C::class,'reservations'])->name('reservations');Route::post('reservations',[C::class,'reserve'])->name('reserve');Route::post('reservations/{id}/cancel',[C::class,'cancel'])->whereNumber('id')->name('cancel');}
 });
}
