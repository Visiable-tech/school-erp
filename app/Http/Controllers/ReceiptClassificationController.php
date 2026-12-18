<?php

namespace App\Http\Controllers;

use App\Services\ReceiptClassification as Classification;
use App\Services\SchoolBankLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReceiptClassificationController extends Controller
{
    private function school(): int
    {
        $user = auth()->user();
        abort_unless($user->status && $user->school_id, 403);
        return $user->school_id;
    }

    public function index(Request $request)
    {
        $school = $this->school();
        $request->validate(['edit'=>'nullable|integer|min:1']);
        $types = Classification::TYPES;
        $rows = Classification::options($school);
        $counts = DB::table('account_receipt_categories')->where('school_id',$school)
            ->whereNotNull('classification_id')->groupBy('classification_id')
            ->selectRaw('classification_id, COUNT(*) as total')->pluck('total','classification_id');
        $edit = $request->filled('edit') ? $rows->firstWhere('id',(int)$request->edit) : null;
        abort_if($request->filled('edit') && !$edit,404);
        if ($edit) abort_unless(auth()->user()->can('accounts.ledger.create'),403);
        return view('accounts.receipt-classifications',compact('rows','types','counts','edit'));
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, int $id)
    {
        return $this->save($request,$id);
    }

    private function save(Request $request, ?int $id = null)
    {
        $school = $this->school();
        DB::transaction(function () use ($request,$school,$id) {
            SchoolBankLedger::lockSchool($school);
            Classification::ensureDefaults($school);
            $row = $id ? Classification::query($school)->where('id',$id)->first() : null;
            abort_if($id && !$row,404);

            $unique = Rule::unique('account_receipt_classifications','name')->where('school_id',$school);
            if ($row) $unique->ignore($row->id);
            $v = $request->validate([
                'name'=>['required','string','max:150',$unique],
                'base_type'=>['required',Rule::in(array_keys(Classification::TYPES))],
            ]);
            if ($row && $row->base_type !== $v['base_type']) {
                $used = DB::table('account_receipt_categories')->where('school_id',$school)
                    ->where('classification_id',$row->id)->exists();
                if ($row->system_key || $used) {
                    throw ValidationException::withMessages(['base_type'=>'Accounting type cannot change for a default or linked classification. Create a new classification instead.']);
                }
            }
            if ($row) {
                Classification::query($school)->where('id',$row->id)->update($v+['updated_at'=>now()]);
            } else {
                DB::table('account_receipt_classifications')->insert($v+[
                    'school_id'=>$school,'created_at'=>now(),'updated_at'=>now(),
                ]);
            }
        });
        return redirect()->route('accounts.cash-documents.classifications')->with('success',$id?'Classification updated.':'Classification added.');
    }
}
