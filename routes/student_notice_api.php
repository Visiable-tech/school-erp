<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StudentNoticeController as N;
Route::prefix('student/notices')->middleware('auth:sanctum')->group(function(){
 Route::get('/',[N::class,'index']);
 Route::get('unread-count',[N::class,'unreadCount']);
 Route::post('read-all',[N::class,'readAll']);
 Route::get('{id}',[N::class,'show'])->whereNumber('id');
 Route::post('{id}/read',[N::class,'read'])->whereNumber('id');
 Route::get('{id}/attachments/{file}',[N::class,'download'])->whereNumber(['id','file'])->name('api.student.notices.download');
});
