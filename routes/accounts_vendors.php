<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountVendorController;
Route::middleware(['auth','permission:accounts.view'])->prefix('accounts/vendors')->name('accounts.vendors.')->group(function(){
 Route::get('/',[AccountVendorController::class,'index'])->name('index');
 Route::get('/payment-register',[AccountVendorController::class,'register'])->name('register');
 Route::get('/payments',[AccountVendorController::class,'payments'])->name('payments');
 Route::get('/{id}/edit',[AccountVendorController::class,'edit'])->middleware('permission:accounts.vendor.manage')->name('edit');
 Route::delete('/{id}',[AccountVendorController::class,'destroy'])->middleware('permission:accounts.vendor.manage')->name('destroy');
 Route::post('/',[AccountVendorController::class,'store'])->middleware('permission:accounts.vendor.manage')->name('store');
 Route::put('/{id}',[AccountVendorController::class,'update'])->middleware('permission:accounts.vendor.manage')->name('update');
 Route::post('/{id}/on-account',[AccountVendorController::class,'onAccount'])->middleware('permission:accounts.vendor.pay')->name('on-account');
 Route::match(['put','delete'],'/{vendorId}/transactions/{kind}/{id}',[AccountVendorController::class,'changeTransaction'])->name('transaction.change');
 Route::get('/{id}/ledger',[AccountVendorController::class,'ledger'])->name('ledger');
 Route::post('/{id}/invoices',[AccountVendorController::class,'invoice'])->middleware('permission:accounts.vendor.invoice')->name('invoice');
 Route::post('/invoices/{id}/review',[AccountVendorController::class,'review'])->middleware('permission:accounts.vendor.approve')->name('review');
 Route::post('/invoices/{id}/pay',[AccountVendorController::class,'pay'])->middleware('permission:accounts.vendor.pay')->name('pay');
 Route::put('/invoices/{id}',[AccountVendorController::class,'modifyInvoice'])->middleware('permission:accounts.vendor.invoice')->name('invoice.update');
 Route::delete('/invoices/{id}',[AccountVendorController::class,'deleteInvoice'])->middleware('permission:accounts.vendor.invoice')->name('invoice.delete');
 Route::get('/payments/{id}/voucher',[AccountVendorController::class,'voucher'])->name('voucher');
});
