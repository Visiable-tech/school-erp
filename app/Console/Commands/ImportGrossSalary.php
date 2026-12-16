<?php

namespace App\Console\Commands;

use App\Services\GrossSalaryImport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportGrossSalary extends Command
{
    protected $signature = 'hr:import-gross-salary
        {files* : Paths to one or more CSV files}
        {--school= : Existing school ID}
        {--effective=2026-11-01 : Effective date (first of month)}
        {--apply : Apply only after interactive date confirmation}';
    protected $description = 'Preview employee code and gross salary changes; never imports net salary or payments.';

    public function handle(GrossSalaryImport $import): int
    {
        $school = filter_var($this->option('school'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $date = (string)$this->option('effective');
        if (!$school || !DB::table('schools')->where('id',$school)->exists()) {
            $this->error('Pass a valid --school ID.');
            return self::FAILURE;
        }
        try {
            $rows = GrossSalaryImport::read($this->argument('files'));
            $plan = $import->preview($school,$date,$rows);
            $this->info('Effective from '.$date.'; CSV gross total: '.number_format(array_sum(array_column($rows,'gross')),2));
            $this->table(['CSV Name','ERP Name','Employee ID','User ID','Old Code','New Code','Old Gross','New Gross','Status'],
                array_map(fn ($r)=>[$r['name'],$r['employee_name'],$r['employee_id'],$r['user_id'],$r['old_code'],$r['code'],$r['old_gross'],$r['gross'],$r['error']??($r['change']?'Ready':'Unchanged')],$plan['rows']));
            $this->info(count($rows).' input rows; '.$plan['errors'].' blocked; '.$plan['changes'].' changes.');
            if ($plan['finalized']) $this->warn('Finalized months remain unchanged: '.implode(', ',$plan['finalized']));
            if ($plan['errors']) {
                $this->error('No changes applied. Resolve all blocked rows.');
                return self::FAILURE;
            }
            if (!$this->option('apply') || !$plan['changes']) {
                $this->info('No database changes. Use --apply to request confirmation.');
                return self::SUCCESS;
            }
            if (!$this->input->isInteractive() || $this->ask('Type the effective date '.$date.' to confirm employee code and gross salary updates') !== $date) {
                $this->warn('Cancelled. Nothing applied.');
                return self::FAILURE;
            }
            $count = $import->apply($school,$date,$rows,$plan['hash']);
            $this->info($count.' records changed. Review and regenerate affected draft payroll.');
            return self::SUCCESS;
        } catch (\Illuminate\Database\QueryException $e) {
            $this->error('Database operation failed. Verify migration/schema and resolve conflicts. No import committed.');
            return self::FAILURE;
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
