<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LibraryDigitalController as C;
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('library-centre/digital')->name('library-centre.digital.')->group(function(){Route::get('/',[C::class,'index'])->name('index');Route::post('/',[C::class,'store'])->name('store');Route::post('/{id}/toggle',[C::class,'toggle'])->whereNumber('id')->name('toggle');Route::get('/{id}/download',[C::class,'download'])->whereNumber('id')->name('download');});
