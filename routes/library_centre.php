<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LibraryCentreController as C;
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('library-centre')->name('library-centre.')->group(function(){
 Route::post('/import',[C::class,'import'])->name('import');
 Route::post('/edit/{kind}/{id}',[C::class,'edit'])->name('edit');
 Route::post('/fine/{id}',[C::class,'fine'])->name('fine');
 Route::get('/',[C::class,'dashboard'])->name('dashboard');
 Route::get('/records/{kind}',[C::class,'records'])->name('records');
 Route::post('/records/{kind}',[C::class,'store'])->name('store');
 Route::post('/loans/{id}/{action}',[C::class,'loanAction'])->name('loan-action');
 Route::post('/reservations/{id}/cancel',[C::class,'cancel'])->name('cancel');
});
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('library-centre/purchase')->name('library-centre.purchase.')->group(function(){
 Route::get('/',[\App\Http\Controllers\LibraryPurchaseController::class,'index'])->name('index');
 Route::post('/store/{kind}',[\App\Http\Controllers\LibraryPurchaseController::class,'store'])->name('store');
 Route::post('/order/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'order'])->name('order');
 Route::post('/receive/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'receive'])->name('receive');
 Route::get('/invoice/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'invoice'])->name('invoice');
});
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('library-centre/activities')->name('library-centre.activities.')->group(function(){
 Route::get('/',[\App\Http\Controllers\LibraryActivityController::class,'index'])->name('index');
 Route::post('/store/{kind}',[\App\Http\Controllers\LibraryActivityController::class,'store'])->name('store');
 Route::post('/reading/{id}',[\App\Http\Controllers\LibraryActivityController::class,'complete'])->name('complete');
});
