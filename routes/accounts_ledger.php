<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountLedgerController;
Route::middleware(['auth','permission:accounts.view','permission:accounts.ledger.view'])->prefix('accounts/ledger')->name('accounts.ledger.')->group(function(){
Route::get('/',[AccountLedgerController::class,'index'])->name('index');
Route::post('/accounts',[AccountLedgerController::class,'account'])->middleware('permission:accounts.ledger.create')->name('account');
Route::post('/entries',[AccountLedgerController::class,'store'])->middleware('permission:accounts.ledger.create')->name('store');
Route::post('/entries/{id}/review',[AccountLedgerController::class,'review'])->middleware('permission:accounts.ledger.approve')->name('review');
Route::get('/book/{id}',[AccountLedgerController::class,'book'])->name('book');
});
Route::middleware(['auth','permission:accounts.view','permission:accounts.ledger.view'])->prefix('accounts/fund-transfers')->name('accounts.transfers.')->group(function(){
Route::get('/',[\App\Http\Controllers\FundTransferController::class,'index'])->name('index');
Route::post('/',[\App\Http\Controllers\FundTransferController::class,'store'])->middleware('permission:accounts.ledger.create')->name('store');
Route::get('/{id}',[\App\Http\Controllers\FundTransferController::class,'show'])->whereNumber('id')->name('show');
Route::get('/{id}/document',[\App\Http\Controllers\FundTransferController::class,'document'])->whereNumber('id')->name('document');
Route::post('/{id}/reverse',[\App\Http\Controllers\FundTransferController::class,'reverse'])->whereNumber('id')->middleware('permission:accounts.ledger.approve')->name('reverse');
});

Route::middleware(['auth','permission:accounts.view','permission:accounts.ledger.view'])->prefix('accounts/cash-documents')->name('accounts.cash-documents.')->group(function(){
 Route::get('/opening',[\App\Http\Controllers\AccountCashDocumentController::class,'opening'])->name('opening');
 Route::get('/receipts',[\App\Http\Controllers\AccountCashDocumentController::class,'receipts'])->name('receipts');
 Route::get('/classifications',[\App\Http\Controllers\ReceiptClassificationController::class,'index'])->name('classifications');
 Route::post('/classifications',[\App\Http\Controllers\ReceiptClassificationController::class,'store'])->middleware('permission:accounts.ledger.create')->name('classifications.store');
 Route::put('/classifications/{id}',[\App\Http\Controllers\ReceiptClassificationController::class,'update'])->whereNumber('id')->middleware('permission:accounts.ledger.create')->name('classifications.update');
 Route::post('/category',[\App\Http\Controllers\AccountCashDocumentController::class,'category'])->middleware('permission:accounts.ledger.create')->name('category');
 Route::post('/category/{id}',[\App\Http\Controllers\AccountCashDocumentController::class,'toggle'])->whereNumber('id')->middleware('permission:accounts.ledger.create')->name('category.toggle');
 Route::post('/entry/{kind}',[\App\Http\Controllers\AccountCashDocumentController::class,'store'])->whereIn('kind',['opening','receipt'])->middleware('permission:accounts.ledger.create')->name('store');
 Route::post('/{id}/reverse',[\App\Http\Controllers\AccountCashDocumentController::class,'reverse'])->whereNumber('id')->middleware('permission:accounts.ledger.create')->name('reverse');
 Route::get('/{id}/print',[\App\Http\Controllers\AccountCashDocumentController::class,'print'])->whereNumber('id')->name('print');
 Route::get('/{id}/document',[\App\Http\Controllers\AccountCashDocumentController::class,'document'])->whereNumber('id')->name('document');
});
