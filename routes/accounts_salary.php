<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountSalaryController;
use App\Http\Controllers\AccountPaidDaysController;

Route::middleware(['auth','permission:accounts.view','permission:accounts.salary.view'])->prefix('accounts/salary')->name('accounts.salary.')->group(function(){
    Route::get('/',[AccountSalaryController::class,'index'])->name('index');
    Route::get('/export',[AccountSalaryController::class,'export'])->name('export');
    Route::get('/voucher/{id}',[AccountSalaryController::class,'voucher'])->name('voucher');
    Route::get('/paid-days/template',[AccountPaidDaysController::class,'template'])->middleware('permission:accounts.salary.process')->name('paid-days.template');
    Route::post('/paid-days/preview',[AccountPaidDaysController::class,'preview'])->middleware('permission:accounts.salary.process')->name('paid-days.preview');
    Route::post('/paid-days/apply',[AccountPaidDaysController::class,'apply'])->middleware('permission:accounts.salary.process')->name('paid-days.apply');
    Route::post('/runs/{id}/finalize',[AccountPaidDaysController::class,'finalize'])->middleware('permission:accounts.salary.finalize')->name('finalize');
    Route::post('/{id}/pay',[AccountSalaryController::class,'pay'])->middleware('permission:accounts.salary.pay')->name('pay');
});
