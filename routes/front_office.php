<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FrontOfficeController;
use App\Http\Controllers\FrontOfficeWorkflowController;
Route::middleware('auth')->prefix('front-office')->name('front-office.')->group(function(){
 Route::get('/',[FrontOfficeController::class,'dashboard'])->name('index');
 Route::get('/visitors',[FrontOfficeController::class,'index'])->name('visitors');
 Route::get('/create',[FrontOfficeController::class,'create'])->name('create');
 Route::post('/',[FrontOfficeController::class,'store'])->name('store');
 Route::get('/report',[FrontOfficeController::class,'report'])->name('report');
 Route::prefix('workflows/{kind}')->where(['kind'=>'appointments|complaints|calls|materials|courier|gate-pass|lost-found|helpdesk|recruitment|vendor-enquiries|communications'])->name('workflows.')->group(function(){
  Route::get('/',[FrontOfficeWorkflowController::class,'index'])->name('index');
  Route::get('/create',[FrontOfficeWorkflowController::class,'create'])->name('create');
  Route::post('/',[FrontOfficeWorkflowController::class,'store'])->name('store');
  Route::get('/{id}',[FrontOfficeWorkflowController::class,'show'])->whereNumber('id')->name('show');
  Route::get('/{id}/print',[FrontOfficeWorkflowController::class,'printPass'])->whereNumber('id')->name('print');
  Route::get('/{id}/edit',[FrontOfficeWorkflowController::class,'edit'])->whereNumber('id')->name('edit');
  Route::put('/{id}',[FrontOfficeWorkflowController::class,'update'])->whereNumber('id')->name('update');
 });
 Route::get('/{id}/edit',[FrontOfficeController::class,'edit'])->whereNumber('id')->name('edit');
 Route::put('/{id}',[FrontOfficeController::class,'update'])->whereNumber('id')->name('update');
 Route::post('/{id}/checkout',[FrontOfficeController::class,'checkout'])->whereNumber('id')->name('checkout');
});
