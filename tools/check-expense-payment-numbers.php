<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Services\ExpensePaymentNumber as Number;

function check($ok,$label) { if(!$ok)throw new RuntimeException('FAIL '.$label); echo 'PASS '.$label.PHP_EOL; }

try {
    if(!function_exists('exec'))throw new RuntimeException('Enable exec for lint checks.');
    foreach(['app/Services/ExpensePaymentNumber.php','app/Console/Commands/NumberExpensePayments.php','app/Http/Controllers/AccountsController.php','app/Http/Controllers/DailyCashflowController.php','database/migrations/2026_12_18_160000_add_expense_payment_numbers.php'] as $f) {
        passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/'.$f),$code);
        check($code===0,$f);
    }
    foreach(['accounts/daily-cashflow.blade.php','accounts/expenses.blade.php','accounts/voucher.blade.php'] as $f) {
        $tmp=tempnam(sys_get_temp_dir(),'pmt');
        try {
            file_put_contents($tmp,$app->make('blade.compiler')->compileString(file_get_contents($root.'/resources/views/'.$f)));
            passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp),$code);
            check($code===0,$f);
        } finally { unlink($tmp); }
    }
    check(Number::format('2026-2027',1)==='PMT/2026-2027/000001','Format');
    if(!in_array('sqlite',PDO::getAvailableDrivers(),true))throw new RuntimeException('Enable pdo_sqlite for isolated test.');
    config(['database.connections.expense_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],'database.default'=>'expense_test']);
    $db=DB::connection('expense_test');$schema=$db->getSchemaBuilder();
    $schema->create('schools',fn($t)=>$t->id());
    $schema->create('academic_years',function($t){$t->id();$t->integer('school_id');$t->date('start_date');$t->date('end_date');});
    $schema->create('account_expenses',function($t){$t->id();$t->integer('school_id');$t->integer('academic_year_id');});
    $schema->create('account_expense_payments',function($t){$t->id();$t->integer('school_id');$t->integer('expense_id');$t->date('payment_date');$t->decimal('amount',12,2);$t->string('reference')->nullable();$t->string('payment_no')->nullable();$t->unique(['school_id','payment_no']);});
    $schema->create('account_expense_payment_sequences',function($t){$t->id();$t->integer('school_id');$t->integer('academic_year_id');$t->string('year_label');$t->integer('last_number');$t->unique(['school_id','academic_year_id']);$t->unique(['school_id','year_label']);});
    $db->table('schools')->insert([['id'=>1],['id'=>2]]);
    $db->table('academic_years')->insert([
        ['id'=>1,'school_id'=>1,'start_date'=>'2026-04-01','end_date'=>'2027-03-31'],
        ['id'=>2,'school_id'=>1,'start_date'=>'2027-04-01','end_date'=>'2028-03-31'],
        ['id'=>3,'school_id'=>2,'start_date'=>'2026-04-01','end_date'=>'2027-03-31'],
    ]);
    $db->table('account_expenses')->insert([
        ['id'=>10,'school_id'=>1,'academic_year_id'=>1],['id'=>11,'school_id'=>1,'academic_year_id'=>1],
        ['id'=>12,'school_id'=>1,'academic_year_id'=>2],['id'=>13,'school_id'=>2,'academic_year_id'=>3],
    ]);
    $db->table('account_expense_payments')->insert([
        ['id'=>1,'school_id'=>1,'expense_id'=>10,'payment_date'=>'2026-12-02','amount'=>440,'reference'=>'UTR-1'],
        ['id'=>2,'school_id'=>1,'expense_id'=>11,'payment_date'=>'2026-12-01','amount'=>200,'reference'=>null],
        ['id'=>3,'school_id'=>1,'expense_id'=>12,'payment_date'=>'2027-04-02','amount'=>100,'reference'=>null],
        ['id'=>4,'school_id'=>2,'expense_id'=>13,'payment_date'=>'2026-12-02','amount'=>55,'reference'=>null],
    ]);
    check($kernel->call('accounts:number-expense-payments',['--school'=>1])===0,'Preview');
    check($db->table('account_expense_payments')->whereNotNull('payment_no')->count()===0,'Preview no writes');
    check($kernel->call('accounts:number-expense-payments',['--school'=>1,'--apply'=>true])===0,'Backfill');
    check($db->table('account_expense_payments')->find(2)->payment_no==='PMT/2026-2027/000001','Historical chronological order');
    check($db->table('account_expense_payments')->find(1)->payment_no==='PMT/2026-2027/000002','Sequence');
    check($db->table('account_expense_payments')->find(3)->payment_no==='PMT/2027-2028/000001','Independent session');
    check($db->table('account_expense_payments')->find(4)->payment_no===null,'School scope');
    check($db->table('account_expense_payments')->find(1)->reference==='UTR-1' && (float)$db->table('account_expense_payments')->find(1)->amount===440.0,'UTR and amount preserved');
    check($kernel->call('accounts:number-expense-payments',['--school'=>1,'--apply'=>true])===0 && $db->table('account_expense_payment_sequences')->where('academic_year_id',1)->value('last_number')==2,'Backfill idempotent');
    check(DB::transaction(function(){Number::lockSchool(1);Number::assertBackfilled(1);return Number::next(1,1);})==='PMT/2026-2027/000003','Next payment');
    echo "Isolated tests complete. Verify actual MySQL workflow locally.".PHP_EOL;
} catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
