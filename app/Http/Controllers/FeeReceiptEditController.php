<?php
namespace App\Http\Controllers;

use App\Models\FeeCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeReceiptEditController extends Controller
{
    public function update(Request $request, FeeCollection $feeReceipt)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['Super Admin', 'Accounts', 'Accountant']) && $user->can('fee-collection.create') && $user->can('fee-collection.view'), 403);
        abort_unless((int)$user->school_id === (int)$feeReceipt->school_id, 403);
        $data = $request->validate([
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'transaction_no' => 'nullable|string|max:100',
            'reason' => 'required|string|max:1000',
        ]);
        DB::transaction(function () use ($user, $feeReceipt, $data) {
            $receipt = FeeCollection::where('school_id', $user->school_id)->whereKey($feeReceipt->id)->lockForUpdate()->firstOrFail();
            abort_if($receipt->isModificationLocked() || $receipt->status !== 'posted', 403);
            // Only manually collected cash/UPI receipts; never change settlement mode.
            abort_unless(in_array(strtolower((string) $receipt->payment_mode), ['cash', 'upi'], true) && $receipt->collected_by && !$receipt->cheque_no, 403);
            if ((\Illuminate\Support\Facades\Schema::hasTable('online_fee_transactions') && DB::table('online_fee_transactions')->where('receipt_id', $receipt->id)->exists()) || $receipt->chequeDdDetail()->exists() || $receipt->refunds()->exists() || DB::table('account_journals')->where('school_id', $user->school_id)->where('source_id', $receipt->id)->where('source', 'like', '%fee%')->exists()) {
                throw ValidationException::withMessages(['reason' => 'Linked financial records exist. Contact Super Admin for reconciliation.']);
            }
            if ($receipt->paymentMode && $receipt->paymentMode->requires_reference && empty($data['transaction_no'])) {
                throw ValidationException::withMessages(['transaction_no' => 'Transaction reference is required for this payment mode.']);
            }
            $before = ['payment_date' => $receipt->payment_date->format('Y-m-d'), 'transaction_no' => $receipt->transaction_no];
            $after = ['payment_date' => $data['payment_date'], 'transaction_no' => $data['transaction_no'] ?? null];
            if ($before === $after) { return; }
            $receipt->update($after);
            DB::table('fee_receipt_edit_logs')->insert([
                'school_id' => $user->school_id, 'fee_collection_id' => $receipt->id,
                'edited_by' => $user->id, 'before_values' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_values' => json_encode($after, JSON_THROW_ON_ERROR), 'reason' => $data['reason'], 'created_at' => now(),
            ]);
        });
        return redirect()->route('fee-receipts.show', $feeReceipt)->with('success', 'Receipt details saved.');
    }
}
