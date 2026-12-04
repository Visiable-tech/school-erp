<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LibraryCentreController as C;
Route::middleware(['auth'])->prefix('library-centre')->name('library-centre.')->group(function(){
 Route::post('/import',[C::class,'import'])->middleware(\App\Http\Middleware\LibraryPermission::class.':books,import')->name('import');
 Route::post('/edit/{kind}/{id}',[C::class,'edit'])->middleware(\App\Http\Middleware\LibraryPermission::class.':edit')->name('edit');
 Route::post('/fine/{id}',[C::class,'fine'])->middleware(\App\Http\Middleware\LibraryPermission::class.':loans,fine')->name('fine');
 Route::get('/',[C::class,'dashboard'])->middleware(\App\Http\Middleware\LibraryPermission::class.':dashboard')->name('dashboard');
 Route::get('/records/{kind}',[C::class,'records'])->middleware(\App\Http\Middleware\LibraryPermission::class.':records')->name('records');
 Route::post('/records/{kind}',[C::class,'store'])->middleware(\App\Http\Middleware\LibraryPermission::class.':store')->name('store');
 Route::post('/loans/{id}/{action}',[C::class,'loanAction'])->middleware(\App\Http\Middleware\LibraryPermission::class.':loan')->name('loan-action');
 Route::post('/reservations/{id}/cancel',[C::class,'cancel'])->middleware(\App\Http\Middleware\LibraryPermission::class.':reservations,cancel')->name('cancel');
});
Route::middleware(['auth'])->prefix('library-centre/purchase')->name('library-centre.purchase.')->group(function(){
 Route::get('/',[\App\Http\Controllers\LibraryPurchaseController::class,'index'])->middleware(\App\Http\Middleware\LibraryPermission::class.':purchase')->name('index');
 Route::post('/store/{kind}',[\App\Http\Controllers\LibraryPurchaseController::class,'store'])->middleware(\App\Http\Middleware\LibraryPermission::class.':purchase-store')->name('store');
 Route::post('/order/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'order'])->middleware(\App\Http\Middleware\LibraryPermission::class.':purchase,order')->name('order');
 Route::post('/receive/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'receive'])->middleware(\App\Http\Middleware\LibraryPermission::class.':purchase,receive')->name('receive');
 Route::get('/invoice/{id}',[\App\Http\Controllers\LibraryPurchaseController::class,'invoice'])->middleware(\App\Http\Middleware\LibraryPermission::class.':purchase,invoice')->name('invoice');
});
Route::middleware(['auth'])->prefix('library-centre/activities')->name('library-centre.activities.')->group(function(){
 Route::get('/',[\App\Http\Controllers\LibraryActivityController::class,'index'])->middleware(\App\Http\Middleware\LibraryPermission::class.':activities')->name('index');
 Route::post('/store/{kind}',[\App\Http\Controllers\LibraryActivityController::class,'store'])->middleware(\App\Http\Middleware\LibraryPermission::class.':activity-store')->name('store');
 Route::post('/reading/{id}',[\App\Http\Controllers\LibraryActivityController::class,'complete'])->middleware(\App\Http\Middleware\LibraryPermission::class.':activities,complete')->name('complete');
});
