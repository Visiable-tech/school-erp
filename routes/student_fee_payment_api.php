<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StudentFeePaymentController as C;
Route::prefix('student/fees')->middleware(['auth:sanctum','throttle:30,1'])->group(function(){Route::get('summary',[C::class,'summary']);Route::get('dues',[C::class,'dues']);Route::post('pay',[C::class,'pay'])->middleware('throttle:5,1');Route::get('payment-status/{txnid}',[C::class,'status']);Route::get('history',[C::class,'history']);Route::get('receipt/{id}',[C::class,'receipt']);});
Route::post('payments/easebuzz/callback',[C::class,'callback'])->middleware('throttle:60,1')->name('easebuzz.callback');
Route::post('payments/easebuzz/webhook',[C::class,'callback'])->middleware('throttle:60,1');
