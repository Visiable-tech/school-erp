<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryStoreController as C;
Route::middleware(['auth','role:Admin|Super Admin'])->prefix('inventory-store')->name('inventory-store.')->group(function(){
 Route::get('/',[C::class,'dashboard'])->name('dashboard');
 Route::get('/master/{kind}',[C::class,'master'])->name('master');
 Route::post('/master/{kind}',[C::class,'saveMaster'])->name('master.save');
 Route::get('/stock/{type}',[C::class,'stock'])->name('stock');
 Route::post('/stock/{type}',[C::class,'postStock'])->name('stock.save');
 Route::get('/ledger',[C::class,'ledger'])->name('ledger');
});
