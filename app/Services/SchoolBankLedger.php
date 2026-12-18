<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolBankLedger
{
    public static function lockSchool(int $school): void
    {
        abort_unless(DB::table('schools')->where('id', $school)->lockForUpdate()->first(), 404);
    }

    public static function label(string $bank, string $number): string
    {
        $number = preg_replace('/\s+/u', '', trim($number));
        $last = mb_substr($number, -4);
        if (mb_strlen($number) < 4) {
            $last = '';
        }
        return mb_substr($bank, 0, 135).' - ****'.$last;
    }

    public static function bankRows(int $school)
    {
        return DB::table('school_accounts as s')
            ->join('bank_masters as b', function ($join) {
                $join->on('b.id', '=', 's.bank_master_id')->on('b.school_id', '=', 's.school_id');
            })
            ->where('s.school_id', $school)
            ->select('s.*', 'b.bank_name');
    }

    // Caller must hold the school lock inside a transaction.
    public static function ensure(int $school, int $id): void
    {
        $bank = self::bankRows($school)->where('s.id', $id)->first();
        abort_unless($bank, 422, 'Invalid school bank account.');
        $ledgers = DB::table('account_ledger_accounts')->where('school_id', $school);
        $linked = (clone $ledgers)->where('school_account_id', $id)->lockForUpdate()->first();
        $label = self::label($bank->bank_name, $bank->account_number);
        if ($linked) {
            abort_unless($linked->type === 'bank', 422, 'Invalid school bank ledger mapping.');
            (clone $ledgers)->where('id', $linked->id)->update(['name' => $label, 'updated_at' => now()]);
            return;
        }
        if (!$bank->status) {
            return;
        }
        $code = 'SB-'.$id;
        if ((clone $ledgers)->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['account_number' => 'Ledger code '.$code.' already exists; resolve the code conflict before syncing.']);
        }
        DB::table('account_ledger_accounts')->insert([
            'school_id' => $school, 'code' => $code, 'name' => $label, 'type' => 'bank',
            'school_account_id' => $id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // Only explicitly mapped, active bank accounts are selectable once school banks exist.
    // Legacy unmapped ledgers remain available for historical registers and reconciliation.
    public static function selectable(int $school)
    {
        $query = DB::table('account_ledger_accounts')->where('school_id', $school);
        return $query->where(function ($q) use ($school) {
            $q->where('type', 'cash')->orWhere(function ($bank) use ($school) {
                $bank->where('type', 'bank')->where(function ($linked) use ($school) {
                    $linked->whereIn('school_account_id', DB::table('school_accounts')
                        ->where('school_id', $school)->where('status', 1)->select('id'))
                        ->orWhere(function ($legacy) use ($school) {
                            $legacy->whereNull('school_account_id')->whereNotExists(function ($s) use ($school) {
                                $s->selectRaw('1')->from('school_accounts')->where('school_id', $school);
                            });
                        });
                });
            });
        });
    }
}
