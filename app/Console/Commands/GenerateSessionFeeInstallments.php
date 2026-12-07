<?php
namespace App\Console\Commands;

use App\Models\FeeStructure;
use App\Services\FeeInstallmentGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use RuntimeException;

class GenerateSessionFeeInstallments extends Command
{
    protected $signature = 'erp:generate-session-installments {--apply : Generate schedules after validation}';
    protected $description = 'Preview or generate the 2027-2028 S5 fee installment schedules';

    public function handle(FeeInstallmentGenerator $generator): int
    {
        try {
            DB::transaction(function () use ($generator) {
                $year = DB::table('academic_years')->where('school_id',1)->where('id',2)->lockForUpdate()->first();
                if (!$year || $year->start_date !== '2027-04-01' || $year->end_date !== '2028-03-31' || !$year->status) {
                    throw new RuntimeException('Unexpected academic year.');
                }
                $rates = require app_path('Support/s6_rates.php');
                $templates = FeeStructure::where('school_id',1)->where('academic_year_id',2)->lockForUpdate()->get();
                if ($templates->count() !== 38) throw new RuntimeException('Expected exactly 38 S5 templates.');
                if (DB::table('student_fee_assignments')->where('school_id',1)->where('academic_year_id',2)->exists() || DB::table('student_fee_dues')->where('school_id',1)->where('academic_year_id',2)->whereNotNull('fee_structure_id')->exists()) throw new RuntimeException('Student fee assignments or structured dues already exist. Stop for review.');
                $pending = []; $total = 0; $components = 0;
                foreach ($rates as [$name,$class,$section,$category,$amounts]) {
                    $matches = $templates->where('name',$name);
                    if ($matches->count() !== 1) throw new RuntimeException('Missing or duplicate template: '.$name);
                    $f = $matches->first();
                    if ($f->status || (int)$f->school_class_id !== $class || $f->admission_category !== $category || !DB::table('sections')->where('id',$f->section_id)->where('school_id',1)->where('academic_year_id',2)->where('school_class_id',$class)->where('name',$section)->where('status',1)->exists()) throw new RuntimeException('Invalid or active template: '.$name);
                    $items = DB::table('fee_structure_items')->where('fee_structure_id',$f->id)->lockForUpdate()->get();
                    if ($items->count() !== count($amounts)) throw new RuntimeException('Wrong component count: '.$name);
                    $expected = 0;
                    foreach ($amounts as $head=>$amount) {
                        $matching = $items->where('fee_head_id',$head);
                        $item = $matching->first();
                        if ($matching->count() !== 1 || !$item->status || (float)$item->amount !== (float)$amount) throw new RuntimeException('Wrong fee amount: '.$name);
                        $h = DB::table('fee_heads as h')->join('fee_cycles as c','c.id','=','h.fee_cycle_id')->where('h.id',$head)->where('h.school_id',1)->where('c.school_id',1)->where('h.status',1)->where('c.status',1)->where('h.collection_type','scheduled')->select('h.name','h.code','h.frequency','c.cycle_type','c.installments_count')->first();
                        $n = $head === 3 ? 12 : 1;
                        $type = $n === 12 ? 'monthly' : 'annual';
                        $codes = [1=>'TUI',2=>'ANNUAL',3=>'MONTHLY',5=>'APPLICATION'];
                        if (!$h || $h->code !== $codes[$head] || $h->frequency !== $type || $h->cycle_type !== $type || (int)$h->installments_count !== $n) throw new RuntimeException('Fee cycle mismatch: '.$head);
                        $expected += $n; $components++;
                    }
                    if (DB::table('fee_installments')->where('fee_structure_id',$f->id)->exists() || DB::table('fee_installments')->whereIn('fee_structure_item_id',$items->pluck('id'))->exists()) throw new RuntimeException('Existing installments found: '.$name.'. No schedules overwritten.');
                    $pending[] = [$f,$expected]; $total += $expected;
                    $this->line($name.': '.$expected.' installments');
                }
                if ($total !== 527 || $components !== 109) throw new RuntimeException('Unexpected schedule totals.');
                if (!$this->option('apply')) { $this->info('Preview: 38 templates, 109 components, 527 installments. No writes.'); return; }
                foreach ($pending as [$f,$expected]) {
                    if ($generator->generate($f) !== $expected) throw new RuntimeException('Generation count mismatch: '.$f->name);
                }
                $this->info('Generated 527 installments. Templates remain inactive.');
            });
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
