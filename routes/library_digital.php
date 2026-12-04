<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LibraryDigitalController as C;
Route::middleware(['auth'])->prefix('library-centre/digital')->name('library-centre.digital.')->group(function(){Route::get('/',[C::class,'index'])->middleware(\App\Http\Middleware\LibraryPermission::class.':digital')->name('index');Route::post('/',[C::class,'store'])->middleware(\App\Http\Middleware\LibraryPermission::class.':digital,create')->name('store');Route::post('/{id}/toggle',[C::class,'toggle'])->whereNumber('id')->middleware(\App\Http\Middleware\LibraryPermission::class.':digital,toggle')->name('toggle');Route::get('/{id}/download',[C::class,'download'])->whereNumber('id')->middleware(\App\Http\Middleware\LibraryPermission::class.':digital,download')->name('download');});
