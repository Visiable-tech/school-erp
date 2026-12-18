<?php
namespace App\Console\Commands;

use App\Services\ExpensePaymentNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NumberExpensePayments extends Command
{
    protected $signature = 'accounts:number-expense-payments {--school= : School ID} {--apply : Persist missing numbers}';
    protected $description = 'Preview or assign permanent numbers to existing daily expense payments';

    public function handle(): int
    {
        $school = filter_var($this->option('school'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$school || !DB::table('schools')->where('id',$school)->exists()) {
            $this->error('Provide a valid school ID.');
            return self::FAILURE;
        }
        try {
            if (!$this->option('apply')) {
                $plan = ExpensePaymentNumber::plan($school);
                $this->table(['Payment ID','Academic year ID','Payment date','Proposed reference'],
                    array_map(fn($r)=>[$r['id'],$r['year_id'],$r['date'],$r['number']], array_slice($plan,0,50)));
                $this->info(count($plan).' unnumbered payments. Preview only (first 50 shown). Re-run with --apply to assign.');
                return self::SUCCESS;
            }
            $count = DB::transaction(function () use ($school) {
                ExpensePaymentNumber::lockSchool($school);
                $plan = ExpensePaymentNumber::plan($school);
                foreach ($plan as $row) {
                    $no = ExpensePaymentNumber::next($school,$row['year_id']);
                    if ($no !== $row['number']) throw new \RuntimeException('Numbering plan changed. Retry after review.');
                    $changed = DB::table('account_expense_payments')->where('school_id',$school)->where('id',$row['id'])
                        ->whereNull('payment_no')->update(['payment_no'=>$no]);
                    if ($changed !== 1) throw new \RuntimeException('Payment changed during numbering. Retry.');
                }
                return count($plan);
            }, 3);
            $this->info("Assigned {$count} expense payment references. Existing numbers, transaction references, amounts, dates and journals are unchanged.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
