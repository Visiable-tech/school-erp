<?php
use Illuminate\Support\Facades\{Route,DB};
use App\Services\EasebuzzFeeService;
Route::middleware(['auth','role:Super Admin|Accounts'])->prefix('online-fees')->group(function(){
 Route::get('/',function(){ $rows=DB::table('online_fee_transactions')->where('school_id',auth()->user()->school_id)->orderByDesc('id')->paginate(30);return view('fees.online-transactions',compact('rows'));})->name('online-fees.index');
 Route::post('/{id}/verify',function($id,EasebuzzFeeService $service){$t=DB::table('online_fee_transactions')->where('school_id',auth()->user()->school_id)->where('id',$id)->first();abort_unless($t,404);$service->verify($t);return back();})->name('online-fees.verify');
});
