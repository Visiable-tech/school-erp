<?php
namespace App\Console\Commands;

use App\Services\VendorPaymentNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NumberVendorPayments extends Command
{
    protected $signature = 'accounts:number-vendor-payments {--school= : School ID} {--apply : Persist missing numbers}';
    protected $description = 'Preview or assign permanent numbers to existing vendor payments';

    public function handle(): int
    {
        $school = filter_var($this->option('school'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$school || !DB::table('schools')->where('id',$school)->exists()) {
            $this->error('Provide a valid school ID.');
            return self::FAILURE;
        }
        try {
            if (!$this->option('apply')) {
                $plan = VendorPaymentNumber::plan($school);
                $this->table(['Payment ID','Academic year ID','Payment date','Proposed reference'],
                    array_map(fn($r)=>[$r['id'],$r['year_id'],$r['date'],$r['number']], array_slice($plan,0,50)));
                $this->info(count($plan).' unnumbered payments. Preview only (first 50 shown). Re-run with --apply to assign.');
                return self::SUCCESS;
            }
            $count = DB::transaction(function () use ($school) {
                VendorPaymentNumber::lockSchool($school);
                $plan = VendorPaymentNumber::plan($school);
                foreach ($plan as $row) {
                    $no = VendorPaymentNumber::next($school,$row['year_id']);
                    if ($no !== $row['number']) throw new \RuntimeException('Numbering plan changed. Retry after review.');
                    $changed = DB::table('account_vendor_payments')->where('school_id',$school)->where('id',$row['id'])
                        ->whereNull('payment_no')->update(['payment_no'=>$no]);
                    if ($changed !== 1) throw new \RuntimeException('Payment changed during numbering. Retry.');
                }
                return count($plan);
            }, 3);
            $this->info("Assigned {$count} vendor payment references. Existing numbers, transaction references, amounts, dates and journals are unchanged.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
