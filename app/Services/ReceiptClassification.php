<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ReceiptClassification
{
    public const TYPES = ['income' => 'Income', 'capital' => 'Capital / Equity', 'loan' => 'Loan / Liability'];
    public const LEDGER_TYPES = ['income' => 'income', 'capital' => 'equity', 'loan' => 'liability'];

    public static function query(int $school)
    {
        return DB::table('account_receipt_classifications')->where('school_id', $school);
    }

    // Caller holds school lock in a transaction. Used for schools created after migration too.
    public static function ensureDefaults(int $school): void
    {
        foreach (self::TYPES as $key => $name) {
            if (self::query($school)->where('system_key', $key)->exists()) {
                continue;
            }
            DB::table('account_receipt_classifications')->insert([
                'school_id' => $school, 'name' => $name, 'base_type' => $key,
                'system_key' => $key, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public static function options(int $school)
    {
        if (self::query($school)->whereNotNull('system_key')->count() < count(self::TYPES)) {
            DB::transaction(function () use ($school) {
                SchoolBankLedger::lockSchool($school);
                self::ensureDefaults($school);
            });
        }
        return self::query($school)->orderBy('name')->get();
    }
}
