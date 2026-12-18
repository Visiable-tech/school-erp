<?php

namespace App\Console\Commands;

use App\Services\SchoolBankLedger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncSchoolBankLedgers extends Command
{
    protected $signature = 'accounts:sync-school-banks
        {--school= : Required school ID}
        {--apply : Apply the reviewed plan}
        {--link-ledger= : Existing unmapped bank ledger code, if ownership is verified}
        {--link-school-account= : School account ID for that existing ledger}';

    protected $description = 'Preview or synchronize school bank accounts with separate accounting ledgers';

    public function handle(): int
    {
        $school = filter_var($this->option('school'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $code = $this->option('link-ledger');
        $target = $this->option('link-school-account');
        if (!$school || !DB::table('schools')->where('id', $school)->exists()
            || (($code !== null) !== ($target !== null))
            || ($target !== null && !filter_var($target, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]))) {
            $this->error('Provide a valid school ID and either both link options or neither.');
            return self::FAILURE;
        }
        $banks = SchoolBankLedger::bankRows($school)->orderBy('s.id')->get();
        $ledgers = DB::table('account_ledger_accounts')->where('school_id', $school)->where('type', 'bank')->get();
        $this->table(['School account ID', 'Bank (masked)', 'Status', 'Mapped ledger'], $banks->map(fn($b) => [
            $b->id, SchoolBankLedger::label($b->bank_name, $b->account_number), $b->status ? 'Active' : 'Inactive',
            $ledgers->firstWhere('school_account_id', $b->id)->code ?? 'Not linked',
        ])->all());
        $this->table(['Unmapped ledger code', 'Ledger ID'], $ledgers->whereNull('school_account_id')->map(fn($l) => [$l->code, $l->id])->all());
        if ($code !== null) {
            $this->warn('Proposed link: existing ledger '.$code.' to school account ID '.$target.'. All historical entries remain on that ledger.');
        }
        if (!$this->option('apply')) {
            $this->info('Preview only. Add --apply to save. Do not link an existing ledger unless its entire history belongs to that bank.');
            return self::SUCCESS;
        }
        try {
            DB::transaction(function () use ($school, $code, $target) {
                SchoolBankLedger::lockSchool($school);
                $q = DB::table('account_ledger_accounts')->where('school_id', $school);
                if ($code !== null) {
                    $bank = SchoolBankLedger::bankRows($school)->where('s.id', (int)$target)->first();
                    $old = (clone $q)->where('code', $code)->where('type', 'bank')->lockForUpdate()->first();
                    if (!$bank || !$bank->status || !$old ||
                        ($old->school_account_id !== null && (int)$old->school_account_id !== (int)$target) ||
                        (clone $q)->where('school_account_id', (int)$target)->where('id', '!=', $old->id)->exists()) {
                        throw new \RuntimeException('Cannot link: invalid/inactive bank, invalid ledger, or conflicting existing mapping. No changes saved.');
                    }
                    (clone $q)->where('id', $old->id)->update(['school_account_id' => (int)$target, 'updated_at' => now()]);
                }
                foreach (SchoolBankLedger::bankRows($school)->orderBy('s.id')->get() as $bank) {
                    SchoolBankLedger::ensure($school, $bank->id);
                }
            });
        } catch (\Throwable $e) {
            $this->error('Synchronization failed. No changes saved: '.$e->getMessage());
            return self::FAILURE;
        }
        $this->info('Synchronization completed. No journal lines, transfers, receipts or balances were moved.');
        return self::SUCCESS;
    }
}
