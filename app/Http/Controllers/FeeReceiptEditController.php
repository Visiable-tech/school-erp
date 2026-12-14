<?php
namespace App\Http\Controllers;

use App\Models\FeeCollection;
use App\Models\StudentFeeDue;
use App\Services\FeeLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class FeeReceiptEditController extends Controller
{
    public function update(Request $request, FeeCollection $feeReceipt, FeeLedgerService $ledger)
    {
        $user = $request->user();
        abort_unless($user->can('fee-collection.create') && $user->can('fee-collection.view'), 403);
        abort_unless((int)$user->school_id === (int)$feeReceipt->school_id, 403);
        $data = $request->validate([
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'amounts' => 'required|array|min:1',
            'amounts.*' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
            'reason' => 'required|string|max:1000',
        ]);
        $fail = static function ($message) { throw ValidationException::withMessages(['receipt' => $message]); };
        DB::transaction(function () use ($user, $feeReceipt, $data, $ledger, $fail) {
            $receipt = FeeCollection::where('school_id', $user->school_id)->whereKey($feeReceipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status !== 'posted' || !in_array(strtolower((string)$receipt->payment_mode), ['cash','upi'], true) || !$receipt->collected_by || $receipt->cheque_no) $fail('Only posted manual cash/UPI receipts can be edited.');
            if ((Schema::hasTable('online_fee_transactions') && DB::table('online_fee_transactions')->where('receipt_id', $receipt->id)->exists()) || $receipt->chequeDdDetail()->exists() || $receipt->refunds()->exists() || DB::table('account_journals')->where('school_id', $user->school_id)->where('source_id', $receipt->id)->where('source', 'like', '%fee%')->exists()) $fail('Linked gateway, refund, instrument or journal records require reconciliation.');
            $year = $receipt->academicYear;
            // Advance and late payments may fall outside the academic year.
            if (!$year) $fail('Receipt academic year is missing.');
            $items = $receipt->items()->where('school_id', $user->school_id)->orderBy('student_fee_due_id')->lockForUpdate()->get();
            if ($items->isEmpty() || count($data['amounts']) !== $items->count() || $items->contains(fn($i) => !array_key_exists($i->id, $data['amounts']))) $fail('Receipt items changed. Reload the receipt.');
            $before = ['payment_date'=>$receipt->payment_date->format('Y-m-d'), 'total_amount'=>$receipt->total_amount, 'amounts'=>[]];
            $after = ['payment_date'=>$data['payment_date'], 'total_amount'=>0, 'amounts'=>[]];
            foreach ($items as $item) {
                $due = StudentFeeDue::where('school_id', $user->school_id)->where('student_id', $receipt->student_id)->where('academic_year_id', $receipt->academic_year_id)->whereKey($item->student_fee_due_id)->lockForUpdate()->firstOrFail();
                $old = (int)round((float)$item->amount*100); $new = (int)round((float)$data['amounts'][$item->id]*100);
                $paid = (int)round((float)$due->paid_amount*100); $payable = (int)round((float)$due->payable_amount*100);
                if ($old > $paid || ($new !== $old && ($paid-$old+$new > $payable || $paid-$old+$new < 0))) $fail('Invalid allocation for '.$item->installment_name.'. Check outstanding balance.');
                $before['amounts'][$item->id] = $old/100; $after['amounts'][$item->id] = $new/100;
                $after['total_amount'] += $new;
                if ($new !== $old) {
                    $item->update(['amount'=>$new/100]);
                    $due->update(['paid_amount'=>($paid-$old+$new)/100]);
                    $ledger->recalculateDue($due);
                }
            }
            if ($after['total_amount'] <= 0 || $after['total_amount'] > 999999999999) $fail('Receipt total must be positive and within the allowed limit.');
            $after['total_amount'] /= 100;
            $receipt->update(['payment_date'=>$after['payment_date'], 'total_amount'=>$after['total_amount']]);
            DB::table('fee_receipt_edit_logs')->insert(['school_id'=>$user->school_id,'fee_collection_id'=>$receipt->id,'edited_by'=>$user->id,'before_values'=>json_encode($before, JSON_THROW_ON_ERROR),'after_values'=>json_encode($after, JSON_THROW_ON_ERROR),'reason'=>$data['reason'],'created_at'=>now()]);
        }, 3);
        return redirect()->route('fee-receipts.show', $feeReceipt)->with('success', 'Receipt updated successfully.');
    }
}
