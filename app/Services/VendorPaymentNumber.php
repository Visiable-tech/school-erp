<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class VendorPaymentNumber
{
    public static function lockSchool(int $school): void
    {
        if (!DB::table('schools')->where('id', $school)->lockForUpdate()->first()) {
            throw new RuntimeException('Invalid school.');
        }
    }

    // Call after acquiring the school lock, before inserting a new payment.
    public static function assertBackfilled(int $school): void
    {
        if (DB::table('account_vendor_payments')->where('school_id', $school)->whereNull('payment_no')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment_no'=>'Existing vendor payments require numbering. Ask the administrator to run accounts:number-vendor-payments.']);
        }
    }

    public static function label($year): string
    {
        // Derive from the original payment's configured session dates, not today's date.
        $label = substr((string)$year->start_date, 0, 4).'-'.substr((string)$year->end_date, 0, 4);
        if (!preg_match('/^\d{4}-\d{4}$/D', $label)) {
            throw new RuntimeException('Academic year has invalid start/end dates.');
        }
        return $label;
    }

    public static function format(string $label, int $number): string
    {
        return 'VP/'.$label.'/'.str_pad((string)$number, 6, '0', STR_PAD_LEFT);
    }

    // Caller must hold the school lock within the same DB transaction.
    public static function next(int $school, int $yearId): string
    {
        $year = DB::table('academic_years')->where('school_id',$school)->where('id',$yearId)->first();
        if (!$year) throw new RuntimeException('Invalid vendor academic year.');
        $q = DB::table('account_vendor_payment_sequences')->where('school_id',$school)->where('academic_year_id',$yearId);
        $seq = (clone $q)->lockForUpdate()->first();
        if (!$seq) {
            $label = self::label($year);
            DB::table('account_vendor_payment_sequences')->insert([
                'school_id'=>$school, 'academic_year_id'=>$yearId, 'year_label'=>$label, 'last_number'=>0,
            ]);
            $seq = (clone $q)->first();
        }
        $n = (int)$seq->last_number + 1;
        $ref = self::format($seq->year_label, $n);
        if (DB::table('account_vendor_payments')->where('school_id',$school)->where('payment_no',$ref)->exists()) {
            throw new RuntimeException('Payment number collision; reconcile the sequence before retrying.');
        }
        $q->update(['last_number'=>$n]);
        return $ref;
    }

    public static function pending(int $school)
    {
        return DB::table('account_vendor_payments as p')
            ->leftJoin('account_vendor_invoices as i', function ($j) {
                $j->on('i.id','=','p.invoice_id')->on('i.school_id','=','p.school_id');
            })
            ->leftJoin('academic_years as y', function ($j) {
                $j->on('y.id','=',DB::raw('COALESCE(p.academic_year_id, i.academic_year_id)'))->on('y.school_id','=','p.school_id');
            })
            ->where('p.school_id',$school)->whereNull('p.payment_no')
            ->select('p.id','p.payment_date','p.invoice_id','p.academic_year_id as payment_year_id','i.academic_year_id as invoice_year_id','i.id as matched_invoice_id','y.id as year_id','y.start_date','y.end_date')
            ->orderBy('p.payment_date')->orderBy('p.id');
    }

    // Verify the full batch before assigning anything.
    public static function plan(int $school): array
    {
        $rows = self::pending($school)->get();
        $sequences = DB::table('account_vendor_payment_sequences')->where('school_id',$school)->get()->keyBy('academic_year_id');
        $last = []; $labels = []; $owners = []; $plan = [];
        foreach ($sequences as $seq) {
            $owners[$seq->year_label] = (int)$seq->academic_year_id;
        }
        foreach ($rows as $row) {
            if (!$row->year_id || ($row->invoice_id && !$row->matched_invoice_id) ||
                ($row->invoice_year_id && $row->payment_year_id && (int)$row->invoice_year_id !== (int)$row->payment_year_id)) {
                throw new RuntimeException('Vendor payment '.$row->id.' has missing or conflicting academic year/invoice. Correct it before proceeding.');
            }
            $id = (int)$row->year_id;
            if (!isset($last[$id])) {
                $seq = $sequences->get($id);
                $labels[$id] = $seq ? $seq->year_label : self::label($row);
                if (isset($owners[$labels[$id]]) && $owners[$labels[$id]] !== $id) {
                    throw new RuntimeException('Duplicate academic year date label '.$labels[$id].'. Review school years.');
                }
                $owners[$labels[$id]] = $id;
                $last[$id] = (int)($seq->last_number ?? 0);
            }
            $ref = self::format($labels[$id], ++$last[$id]);
            $plan[] = ['id'=>(int)$row->id,'year_id'=>$id,'date'=>$row->payment_date,'number'=>$ref];
        }
        return $plan;
    }
}
