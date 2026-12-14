<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\PaymentMode;
use App\Models\SchoolAccount;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeDue;
use App\Services\FeeLedgerService;
use App\Services\FeeReceiptNumberService;
use App\Models\FeeChequeDdDetail;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeReceiptController extends Controller
{
    protected FeeLedgerService $ledger;
    protected FeeReceiptNumberService $receiptNumber;


    public function __construct(
        FeeLedgerService $ledger,
        FeeReceiptNumberService $receiptNumber
    ) {
        $this->ledger = $ledger;
        $this->receiptNumber = $receiptNumber;
    }


    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $validated = $request->validate([
            'academic_year_id' => 'nullable|integer',
            'school_class_id' => 'nullable|integer',
            'section_id' => 'nullable|integer',
            'student' => 'nullable|string|max:255',
            'student_id' => 'nullable|integer',
            'suggest' => 'nullable|in:1',
            'receipt_no' => 'nullable|string|max:100',
            'status' => 'nullable|in:posted,cancelled',
        ]);

        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->orderByDesc('start_date')->get();

        // These are enrollment records, not students' current class/section.
        // The receipt itself references student_enrollment_id.
        $enrollmentOptions = StudentEnrollment::with(['schoolClass', 'section'])
            ->where('school_id', $schoolId)
            ->get(['id', 'academic_year_id', 'school_class_id', 'section_id'])
            ->map(fn ($e) => [
                'year_id' => $e->academic_year_id,
                'class_id' => $e->school_class_id,
                'class_name' => $e->schoolClass?->name ?? ('Class #' . $e->school_class_id),
                'section_id' => $e->section_id,
                'section_name' => $e->section?->name ?? ('Section #' . $e->section_id),
            ])->unique(fn ($e) => $e['year_id'].'-'.$e['class_id'].'-'.$e['section_id'])->values();

        $receiptQuery = FeeCollection::with([
                'student', 'academicYear', 'paymentMode', 'collector',
                'enrollment.schoolClass', 'enrollment.section',
            ])
            ->where('school_id', $schoolId)
            ->when($validated['academic_year_id'] ?? null,
                fn ($q, $v) => $q->where('academic_year_id', $v))
            ->when($validated['school_class_id'] ?? null,
                fn ($q, $v) => $q->whereIn('student_enrollment_id',
                    StudentEnrollment::query()->select('id')
                        ->where('school_id', $schoolId)
                        ->where('school_class_id', $v)))
            ->when($validated['section_id'] ?? null,
                fn ($q, $v) => $q->whereIn('student_enrollment_id',
                    StudentEnrollment::query()->select('id')
                        ->where('school_id', $schoolId)
                        ->where('section_id', $v)))
            ->when($validated['status'] ?? null,
                fn ($q, $v) => $q->where('status', $v))
            ->when($validated['receipt_no'] ?? null,
                fn ($q, $v) => $q->where('receipt_no', 'like', '%' . $v . '%'))
            ->when($validated['student_id'] ?? null,
                fn ($q, $v) => $q->where('student_id', $v))
            ->when($validated['student'] ?? null, function ($q, $v) use ($schoolId) {
                $q->whereHas('student', fn ($sq) => $sq->where('school_id', $schoolId)
                    ->where(fn ($match) => $match->where('student_name', 'like', '%' . $v . '%')
                        ->orWhere('admission_no', 'like', '%' . $v . '%')));
            });

        if ($request->boolean('suggest')) {
            if (mb_strlen(trim($validated['student'] ?? '')) < 2) {
                return response()->json([])->header('Cache-Control', 'private, no-store');
            }
            $students = \App\Models\Student::query()->where('school_id', $schoolId)
                ->whereIn('id', (clone $receiptQuery)->select('student_id')->distinct())
                ->orderBy('student_name')->orderBy('id')->limit(20)
                ->get(['id', 'student_name', 'admission_no']);
            return response()->json($students)->header('Cache-Control', 'private, no-store');
        }

        $receipts = $receiptQuery->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('fees.receipts.index', compact(
            'academicYears', 'receipts', 'enrollmentOptions'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $schoolId = Auth::user()->school_id;


        $academicYears = AcademicYear::where(
                'school_id',
                $schoolId
            )
            ->where('status', 1)
            ->orderByDesc('start_date')
            ->get();


        $paymentModes = PaymentMode::where(
                'school_id',
                $schoolId
            )
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();


        $schoolAccounts = SchoolAccount::where(
                'school_id',
                $schoolId
            )
            ->where('status', 1)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->get();


        return view(
            'fees.receipts.create',
            compact(
                'academicYears',
                'paymentModes',
                'schoolAccounts'
            ) + ['onDemandHeads' => \App\Models\FeeHead::where('school_id',$schoolId)->where('status',1)->where('collection_type','on_demand')->orderBy('name')->get()]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | AJAX STUDENTS
    |--------------------------------------------------------------------------
    */

    public function students(Request $request)
    {
        $request->validate([
            'academic_year_id' =>
                'required|integer',
        ]);


        $schoolId = Auth::user()->school_id;


        $enrollments = StudentEnrollment::with([
                'student',
                'schoolClass',
                'section',
            ])
            ->where(
                'school_id',
                $schoolId
            )
            ->where(
                'academic_year_id',
                $request->academic_year_id
            )
            ->where('status', 1)
            ->whereHas(
                'student',
                fn ($query) =>
                    $query->where('status', 1)
            )
            ->orderBy('student_id')
            ->get();


        return response()->json(
            $enrollments->map(
                function ($enrollment) {

                    return [

                        'student_id' =>
                            $enrollment->student_id,

                        'enrollment_id' =>
                            $enrollment->id,

                        'student_name' =>
                            $enrollment->student->student_name
                            ??
                            $enrollment->student->name
                            ??
                            '-',

                        'admission_no' =>
                            $enrollment->student->admission_no
                            ?? '',

                        'class_id' =>
                            $enrollment->school_class_id,

                        'section_id' =>
                            $enrollment->section_id,

                        'class_name' =>
                            $enrollment->schoolClass->name
                            ?? '',

                        'section_name' =>
                            $enrollment->section->name
                            ?? '',
                    ];
                }
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | AJAX DUES
    |--------------------------------------------------------------------------
    */

    public function dues(Request $request)
    {
        $validated = $request->validate([

            'academic_year_id' =>
                'required|integer',

            'student_id' =>
                'required|integer',

            'student_enrollment_id' =>
                'required|integer',
        ]);


        $schoolId = Auth::user()->school_id;


        $dues = StudentFeeDue::with([
                'feeHead',
                'feeInstallment',
            ])
            ->where(
                'school_id',
                $schoolId
            )
            ->where(
                'academic_year_id',
                $validated['academic_year_id']
            )
            ->where(
                'student_id',
                $validated['student_id']
            )
            ->where(
                'student_enrollment_id',
                $validated['student_enrollment_id']
            )
            ->where('status', 1)
            ->where(
                'balance_amount',
                '>',
                0
            )
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();


        return response()->json(
            $dues->map(
                function ($due) {

                    return [

                        'id' =>
                            $due->id,
                        'is_transport' => $due->student_transport_assignment_id !== null,

                        'fee_head' =>
                            $due->fee_head_name
                            ??
                            $due->feeHead?->name
                            ??
                            '-',

                        'installment' =>
                            $due->installment_name
                            ??
                            $due->feeInstallment?->installment_name
                            ??
                            '-',

                        'due_date' =>
                            optional(
                                $due->due_date
                            )->format('d-m-Y'),

                        'payable_amount' =>
                            (float) $due->payable_amount,

                        'paid_amount' =>
                            (float) $due->paid_amount,

                        'balance_amount' => (float) $due->balance_amount,
                        'max_concession' => max(0, min((float) $due->balance_amount - 0.01, (float) $due->base_amount - (float) $due->discount_amount - (float) $due->waiver_amount)),
                    ];
                }
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | STORE RECEIPT
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([

            'academic_year_id' =>
                'required|integer',

            'student_id' =>
                'required|integer',

            'student_enrollment_id' =>
                'required|integer',

            'payment_date' =>
                'required|date',

            'payment_mode_id' =>
                'required|integer',

            'school_account_id' =>
                'nullable|integer',

            'transaction_no' =>
                'nullable|string|max:100',

            'bank_name' =>
                'nullable|string|max:150',

            'cheque_no' =>
                'nullable|string|max:100',

            'cheque_date' =>
                'nullable|date',

            'remarks' =>
                'nullable|string|max:2000',

            'payments' =>
                'required|array',

            'payments.*' => 'nullable|numeric|min:0|decimal:0,2',
            'concessions' => 'nullable|array',
            'concessions.*' => 'nullable|numeric|min:0|decimal:0,2',
        ]);


        $schoolId = Auth::user()->school_id;


        $paymentMode = PaymentMode::where(
                'school_id',
                $schoolId
            )
            ->where(
                'id',
                $validated['payment_mode_id']
            )
            ->where('status', 1)
            ->firstOrFail();


        $concessions = collect($validated['concessions'] ?? [])->filter(fn ($v) => (float) $v > 0);
        abort_if($concessions->isNotEmpty() && !Auth::user()->hasAnyRole(['Super Admin', 'Accounts']), 403);
        $payments = collect(
            $validated['payments']
        )
        ->filter(
            fn ($amount) =>
                (float) $amount > 0
        );


        if ($concessions->keys()->diff($payments->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['concessions' => 'A concession requires a positive payment on the same installment.']);
        }
        if ($payments->isEmpty()) {

            throw ValidationException::withMessages([
                'payments' =>
                    'Enter payment amount for at least one fee due.',
            ]);
        }


        $receipt = DB::transaction(
            function () use (
                $validated,
                $schoolId,
                $paymentMode,
                $payments, $concessions
            ) {

                /*
                |--------------------------------------------------------------------------
                | Validate Enrollment
                |--------------------------------------------------------------------------
                */

                $enrollment = StudentEnrollment::where(
                        'school_id',
                        $schoolId
                    )
                    ->where(
                        'academic_year_id',
                        $validated['academic_year_id']
                    )
                    ->where(
                        'student_id',
                        $validated['student_id']
                    )
                    ->where(
                        'id',
                        $validated['student_enrollment_id']
                    )
                    ->firstOrFail();


                /*
                |--------------------------------------------------------------------------
                | Lock Dues
                |--------------------------------------------------------------------------
                */

                $dueIds = $payments
                    ->keys()
                    ->map(
                        fn ($id) => (int) $id
                    )
                    ->values();


                $dues = StudentFeeDue::where(
                        'school_id',
                        $schoolId
                    )
                    ->where(
                        'academic_year_id',
                        $validated['academic_year_id']
                    )
                    ->where(
                        'student_id',
                        $validated['student_id']
                    )
                    ->where(
                        'student_enrollment_id',
                        $validated['student_enrollment_id']
                    )
                    ->whereIn(
                        'id',
                        $dueIds
                    )
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');


                if (
                    $dues->count()
                    !==
                    $dueIds->count()
                ) {

                    throw ValidationException::withMessages([
                        'payments' =>
                            'One or more selected fee dues are invalid.',
                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Calculate Total
                |--------------------------------------------------------------------------
                */

                $total = 0;


                foreach ($payments as $dueId => $amount) {

                    $amount =
                        round(
                            (float) $amount,
                            2
                        );


                    $due =
                        $dues->get(
                            (int) $dueId
                        );


                    if ($amount <= 0) {
                        continue;
                    }


                    if (
                        $amount
                        >
                        (float) $due->balance_amount
                    ) {

                        throw ValidationException::withMessages([
                            'payments' =>
                                'Payment cannot exceed outstanding balance.',
                        ]);
                    }


                    $concession = round((float) $concessions->get($dueId, 0), 2);
                    if ($concession > 0 && (
                        $concession > $this->ledger->remainingFee($due) ||
                        abs(round($amount + $concession - (float) $due->balance_amount, 2)) > 0.001
                    )) {
                        throw ValidationException::withMessages(['concessions' => 'Concession must be within the remaining base fee and payment must settle the net balance. Reload dues and try again.']);
                    }
                    $total += $amount;
                }


                $total =
                    round(
                        $total,
                        2
                    );


                /*
                |--------------------------------------------------------------------------
                | Generate Receipt Number
                |--------------------------------------------------------------------------
                */

                $receiptNo =
                    $this->receiptNumber
                        ->generate(
                            $schoolId,
                            $validated['academic_year_id']
                        );


                /*
                |--------------------------------------------------------------------------
                | Create Receipt
                |--------------------------------------------------------------------------
                */

                $receipt =
                    FeeCollection::create([

                        'school_id' =>
                            $schoolId,

                        'student_id' =>
                            $validated['student_id'],

                        'student_enrollment_id' =>
                            $validated['student_enrollment_id'],

                        'academic_year_id' =>
                            $validated['academic_year_id'],

                        'receipt_no' =>
                            $receiptNo,

                        'payment_date' =>
                            $validated['payment_date'],

                        'total_amount' =>
                            $total,

                        // Keep legacy snapshot
                        'payment_mode' =>
                            $paymentMode->mode_type
                            ??
                            $paymentMode->name,

                        'payment_mode_id' =>
                            $paymentMode->id,

                        'school_account_id' =>
                            $validated['school_account_id']
                            ?? null,

                        'transaction_no' =>
                            $validated['transaction_no']
                            ?? null,

                        'bank_name' =>
                            $validated['bank_name']
                            ?? null,

                        'cheque_no' =>
                            $validated['cheque_no']
                            ?? null,

                        'cheque_date' =>
                            $validated['cheque_date']
                            ?? null,

                        'remarks' =>
                            $validated['remarks']
                            ?? null,

                        'collected_by' =>
                            Auth::id(),

                        'status' =>
                            'posted',
                    ]);


                /*
                |--------------------------------------------------------------------------
                | Allocate Payments
                |--------------------------------------------------------------------------
                */

                foreach ($payments as $dueId => $amount) {

                    $amount =
                        round(
                            (float) $amount,
                            2
                        );


                    if ($amount <= 0) {
                        continue;
                    }


                    $due =
                        $dues->get(
                            (int) $dueId
                        );


                    FeeCollectionItem::create([

                        'school_id' =>
                            $schoolId,

                        'fee_collection_id' =>
                            $receipt->id,

                        'student_fee_due_id' =>
                            $due->id,

                        'amount' => $amount,
                        'concession_amount' => round((float) $concessions->get($dueId, 0), 2),

                        'fee_head_name' =>
                            $due->fee_head_name
                            ??
                            $due->feeHead?->name
                            ??
                            '-',

                        'installment_name' =>
                            $due->installment_name
                            ??
                            $due->feeInstallment?->installment_name
                            ??
                            '-',

                        'due_date' =>
                            $due->due_date,

                        'due_amount' =>
                            $due->payable_amount,
                    ]);


                    $due->discount_amount = round((float) $due->discount_amount + (float) $concessions->get($dueId, 0), 2);
                    $due->paid_amount =
                        round(
                            (float) $due->paid_amount
                            +
                            $amount,
                            2
                        );


                    $due->save();


                    /*
                    |--------------------------------------------------------------------------
                    | Central Ledger Calculation
                    |--------------------------------------------------------------------------
                    */

                    $this->ledger
                        ->recalculateDue(
                            $due
                        );
                }


                return $receipt;
            }
        );


        return redirect()
            ->route(
                'fee-receipts.show',
                $receipt
            )
            ->with(
                'success',
                'Fee receipt generated successfully.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */

    public function show(
        FeeCollection $feeReceipt
    ) {
        $this->authorizeSchool(
            $feeReceipt
        );


        $feeReceipt->load([
            'student',
            'enrollment.schoolClass',
            'enrollment.section',
            'academicYear',
            'paymentMode',
            'schoolAccount',
            'items.due',
            'collector',
            'cancelledBy',
        ]);


        return view(
            'fees.receipts.show',
            compact('feeReceipt')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PRINT
    |--------------------------------------------------------------------------
    */

    public function print(
        FeeCollection $feeReceipt
    ) {
        $this->authorizeSchool(
            $feeReceipt
        );


        $feeReceipt->load([
            'student',
            'enrollment.schoolClass',
            'enrollment.section',
            'academicYear',
            'paymentMode',
            'schoolAccount',
            'items',
            'collector',
            'school',
        ]);


        return view(
            'fees.receipts.print',
            compact('feeReceipt')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CANCEL / REVERSE RECEIPT
    |--------------------------------------------------------------------------
    */

    public function correct(Request $request, FeeCollection $feeReceipt)
    {
        $this->authorizeSchool($feeReceipt);
        $user = Auth::user();
        abort_unless($user->hasAnyRole(['Super Admin', 'Accounts', 'Accountant'])
            && $user->can('fee-collection.create') && $user->can('fee-collection.view'), 403);
        $request->merge(['correction' => true]);
        return $this->reverseReceipt($request, $feeReceipt);
    }

    public function cancel(Request $request, FeeCollection $feeReceipt)
    {
        $this->authorizeSchool($feeReceipt);
        abort_unless(Auth::user()->hasRole('Super Admin'), 403);
        // Legacy correction requests must pass the same correction checks.
        if ($request->boolean('correction')) {
            return $this->correct($request, $feeReceipt);
        }
        $request->merge(['correction' => false]);
        return $this->reverseReceipt($request, $feeReceipt);
    }

    private function reverseReceipt(
        Request $request,
        FeeCollection $feeReceipt
    ) {
        $this->authorizeSchool($feeReceipt);
        abort_if($feeReceipt->isModificationLocked(), 403, 'Receipt modification period has expired.');

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1980',
            'correction' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($feeReceipt, $validated) {

            $receipt = FeeCollection::where('school_id', $feeReceipt->school_id)
                ->where('id', $feeReceipt->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($receipt->isModificationLocked(), 403, 'Receipt modification period has expired.');

            if ($receipt->status !== 'posted') {
                throw ValidationException::withMessages([
                    'receipt' => 'This receipt has already been cancelled.',
                ]);
            }

            if (!empty($validated['correction'])) {
                abort_unless(in_array(strtolower((string) $receipt->payment_mode), ['cash', 'upi'], true)
                    && $receipt->collected_by && !$receipt->cheque_no, 403,
                    'Only manually collected cash/UPI receipts can be corrected.');
                if (\Illuminate\Support\Facades\Schema::hasTable('online_fee_transactions')) {
                    abort_if(DB::table('online_fee_transactions')->where('school_id', $receipt->school_id)
                        ->where('receipt_id', $receipt->id)->exists(), 403, 'Gateway receipts cannot be corrected.');
                }
            }

            // Never cancel a receipt while an active refund exists.
            $hasActiveRefund = DB::table('fee_refunds')
                ->where('school_id', $receipt->school_id)
                ->where('fee_collection_id', $receipt->id)
                ->where('status', 'posted')
                ->exists();

            if ($hasActiveRefund) {
                throw ValidationException::withMessages([
                    'receipt' => 'This receipt has an active refund. Cancel the refund first before cancelling the receipt.',
                ]);
            }

            // Lock linked Cheque/DD record, if any.
            $chequeDd = FeeChequeDdDetail::where('school_id', $receipt->school_id)
                ->where('fee_collection_id', $receipt->id)
                ->lockForUpdate()
                ->first();

            if ($chequeDd) {
                abort_if(!empty($validated['correction']), 403, 'Cheque/DD receipts cannot be corrected here.');

                // Bounce() already reversed the payment, so never reverse it again.
                if (
                    $chequeDd->clearance_status === 'bounced'
                    || $chequeDd->payment_reversed_at
                ) {
                    throw ValidationException::withMessages([
                        'receipt' => 'This Cheque/DD payment has already been reversed after bounce. The receipt cannot be cancelled again.',
                    ]);
                }

                // Cleared instruments should be corrected through Refund.
                if ($chequeDd->clearance_status === 'cleared') {
                    throw ValidationException::withMessages([
                        'receipt' => 'A cleared Cheque/DD receipt cannot be cancelled. Please use Fee Refund instead.',
                    ]);
                }

                if ($chequeDd->clearance_status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'receipt' => 'The Cheque/DD tracking record is already cancelled. Please reconcile the instrument before cancelling this receipt.',
                    ]);
                }
            }

            $items = FeeCollectionItem::where('school_id', $receipt->school_id)
                ->where('fee_collection_id', $receipt->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'receipt' => 'No fee collection items were found for this receipt.',
                ]);
            }

            // Validate all rows first so the transaction fails before any partial reversal.
            $dueRows = [];

            foreach ($items as $item) {

                $due = StudentFeeDue::where('school_id', $receipt->school_id)
                    ->where('id', $item->student_fee_due_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $itemAmount = round((float) $item->amount, 2);
                $paidAmount = round((float) $due->paid_amount, 2);

                if ($itemAmount > $paidAmount) {
                    throw ValidationException::withMessages([
                        'receipt' => 'This receipt cannot be cancelled because one or more fee dues no longer contain the full receipt allocation.',
                    ]);
                }

                if ((float) $item->concession_amount > (float) $due->discount_amount) {
                    throw ValidationException::withMessages(['receipt' => 'Concession balance cannot be reversed safely.']);
                }
                $dueRows[] = [
                    'concession' => (float) $item->concession_amount,
                    'due' => $due,
                    'amount' => $itemAmount,
                ];
            }

            // Reverse the receipt allocation exactly once.
            foreach ($dueRows as $row) {

                /** @var StudentFeeDue $due */
                $due = $row['due'];

                $due->paid_amount = max(
                    0,
                    round((float) $due->paid_amount - $row['amount'], 2)
                );

                $due->discount_amount = round((float) $due->discount_amount - $row['concession'], 2);
                $due->save();
                $this->ledger->recalculateDue($due);
            }

            // A pending/deposited Cheque/DD closes together with its receipt.
            if (
                $chequeDd
                && in_array(
                    $chequeDd->clearance_status,
                    ['pending', 'deposited'],
                    true
                )
            ) {
                $chequeDd->update([
                    'clearance_status' => 'cancelled',
                    'remarks' => trim(
                        ($chequeDd->remarks ?? '')
                        . "\nReceipt cancellation: "
                        . $validated['cancellation_reason']
                    ),
                    'updated_by' => Auth::id(),
                ]);
            }

            $receipt->update([
                'status' => 'cancelled',
                'cancellation_reason' => (!empty($validated['correction']) ? '[Correction] ' : '') . $validated['cancellation_reason'],
                'cancelled_by' => Auth::id(),
                'cancelled_at' => now(),
            ]);
        });

        if (!empty($validated['correction'])) {
            return redirect()->route('fee-receipts.create')->with('success', 'Original receipt cancelled. Select the same student and enter the corrected payment.');
        }

        return redirect()
            ->route('fee-receipts.show', $feeReceipt)
            ->with(
                'success',
                'Receipt cancelled and fee balances restored successfully.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | School Security
    |--------------------------------------------------------------------------
    */

    private function authorizeSchool(
        FeeCollection $receipt
    ): void {

        abort_unless(
            (int) $receipt->school_id
            ===
            (int) Auth::user()->school_id,
            403
        );
    }
}