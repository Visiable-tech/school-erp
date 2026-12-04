<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryStoreController as C;
Route::middleware(['auth'])->prefix('inventory-store')->name('inventory-store.')->group(function(){
 Route::get('/',[C::class,'dashboard'])->middleware(\App\Http\Middleware\InventoryPermission::class.':dashboard,view')->name('dashboard');
 Route::get('/master/{kind}',[C::class,'master'])->middleware(\App\Http\Middleware\InventoryPermission::class.':master,view')->name('master');
 Route::post('/master/{kind}',[C::class,'saveMaster'])->middleware(\App\Http\Middleware\InventoryPermission::class.':master,create')->name('master.save');
 Route::get('/stock/{type}',[C::class,'stock'])->middleware(\App\Http\Middleware\InventoryPermission::class.':stock,view')->name('stock');
 Route::post('/stock/{type}',[C::class,'postStock'])->middleware(\App\Http\Middleware\InventoryPermission::class.':stock,create')->name('stock.save');
 Route::get('/ledger',[C::class,'ledger'])->middleware(\App\Http\Middleware\InventoryPermission::class.':ledger,view')->name('ledger');
});
