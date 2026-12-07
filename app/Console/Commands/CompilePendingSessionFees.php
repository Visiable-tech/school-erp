<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\AutomaticFeeCompilation;
class CompilePendingSessionFees extends Command
{
    protected $signature='fees:compile-pending {school} {year} {--apply}';
    protected $description='Preview pending enrollment count or compile eligible 2027–2028 fees';
    public function handle(AutomaticFeeCompilation $service): int
    {
        $school=(int)$this->argument('school'); $year=(int)$this->argument('year');
        if (!$service->supported($school,$year)) {$this->error('Unsupported academic year');return 1;}
        $query=$service->pending($school,$year);
        $this->info('Pending enrollments: '.$query->count());
        if (!$this->option('apply')) return 0;
        $counts=[];
        $query->chunkById(50,function($rows)use($service,$school,&$counts){foreach($rows as $row){$r=$service->run($school,$row->id);$counts[$r]=($counts[$r]??0)+1;}});
        $this->line(json_encode($counts));return empty($counts['pending'])?0:1;
    }
}
