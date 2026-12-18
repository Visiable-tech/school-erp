<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Services\SchoolBankLedger;

function check($condition, $description) {
    if (!$condition) throw new RuntimeException('FAIL: '.$description);
    echo "PASS: ".$description.PHP_EOL;
}

try {
    if (!function_exists('exec')) throw new RuntimeException('PHP exec unavailable. Run php -l manually.');
    foreach ([
        'app/Services/SchoolBankLedger.php',
        'app/Console/Commands/SyncSchoolBankLedgers.php',
        'app/Http/Controllers/SchoolAccountController.php',
        'app/Http/Controllers/FundTransferController.php',
        'database/migrations/2026_12_18_150000_link_school_bank_ledger_accounts.php',
    ] as $file) {
        $status = 1;
        passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/'.$file), $status);
        check($status === 0, $file);
    }
    $temp = tempnam(sys_get_temp_dir(), 'bankblade');
    try {
        file_put_contents($temp, $app->make('blade.compiler')->compileString(file_get_contents($root.'/resources/views/accounts/fund-transfers.blade.php')));
        passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($temp), $status);
        check($status === 0, 'Compiled transfer Blade');
    } finally { unlink($temp); }

    check(SchoolBankLedger::label('Test Bank', '00000000001234') === 'Test Bank - ****1234', 'Masked label');

    // All database tests use a new in-memory SQLite connection, never the ERP database.
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Enable pdo_sqlite to run isolated database tests.');
    }
    config(['database.connections.bank_fix_test' => [
        'driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>'', 'foreign_key_constraints'=>true,
    ], 'database.default'=>'bank_fix_test']);
    $db = DB::connection('bank_fix_test');
    $schema = $db->getSchemaBuilder();
    $schema->create('schools', fn($t) => $t->id());
    $schema->create('bank_masters', function($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->string('bank_name');
    });
    $schema->create('school_accounts', function($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->unsignedBigInteger('bank_master_id');
        $t->string('account_number'); $t->boolean('status');
    });
    $schema->create('account_ledger_accounts', function($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->string('code');
        $t->string('name'); $t->string('type'); $t->unsignedBigInteger('school_account_id')->nullable()->unique();
        $t->timestamps(); $t->unique(['school_id','code']);
    });
    $db->table('schools')->insert([['id'=>1],['id'=>2]]);
    $db->table('bank_masters')->insert([
        ['id'=>1,'school_id'=>1,'bank_name'=>'Test Bank'],
        ['id'=>2,'school_id'=>2,'bank_name'=>'Other Bank'],
    ]);
    $db->table('school_accounts')->insert([
        ['id'=>11,'school_id'=>1,'bank_master_id'=>1,'account_number'=>'0000001234','status'=>1],
        ['id'=>12,'school_id'=>1,'bank_master_id'=>1,'account_number'=>'0000005678','status'=>1],
        ['id'=>21,'school_id'=>2,'bank_master_id'=>2,'account_number'=>'0000009999','status'=>1],
    ]);
    $db->table('account_ledger_accounts')->insert([
        ['id'=>1,'school_id'=>1,'code'=>'CASH-001','name'=>'Cash','type'=>'cash'],
        ['id'=>2,'school_id'=>1,'code'=>'BANK-001','name'=>'Existing history','type'=>'bank'],
        ['id'=>3,'school_id'=>2,'code'=>'BANK-001','name'=>'Other bank history','type'=>'bank'],
    ]);
    check($kernel->call('accounts:sync-school-banks', ['--school'=>1]) === 0, 'Preview command');
    check($db->table('account_ledger_accounts')->count() === 3, 'Preview does not write');
    check($kernel->call('accounts:sync-school-banks', ['--school'=>1,'--apply'=>true]) === 0, 'Sync command');
    check(SchoolBankLedger::selectable(1)->count() === 3, 'Cash and two independent school banks');
    check(!SchoolBankLedger::selectable(1)->where('id',2)->exists(), 'Unmapped history not selectable');
    check($db->table('account_ledger_accounts')->find(2)->name === 'Existing history', 'Legacy ledger untouched');
    check($kernel->call('accounts:sync-school-banks', ['--school'=>1,'--apply'=>true]) === 0, 'Repeat sync');
    check($db->table('account_ledger_accounts')->count() === 5, 'No duplicate ledgers');
    $db->table('school_accounts')->where('id',12)->update(['status'=>0]);
    check(SchoolBankLedger::selectable(1)->count() === 2, 'Inactive bank excluded without deletion');
    check($kernel->call('accounts:sync-school-banks', ['--school'=>2,'--link-ledger'=>'BANK-001','--link-school-account'=>21,'--apply'=>true]) === 0, 'Explicit verified mapping');
    check((int)$db->table('account_ledger_accounts')->find(3)->school_account_id === 21, 'Explicit mapping preserves ledger ID');
    check(!SchoolBankLedger::selectable(1)->where('id',3)->exists(), 'School isolation');
    echo "All checks passed. Test real workflow separately on a local database copy.".PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
