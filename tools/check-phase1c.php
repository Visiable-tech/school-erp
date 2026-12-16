<?php
// Run: php tools/check-phase1c.php (from project root, local CLI only).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$files=[
    'app/Services/GrossSalaryImport.php',
    'app/Http/Controllers/GrossSalaryImportController.php',
    'app/Http/Controllers/HrPayrollProcessingController.php',
    'app/Http/Controllers/HrAttendancePhase3Controller.php',
    'app/Http/Controllers/AccountSalaryController.php',
    'app/Http/Controllers/AccountReportController.php',
    'app/Http/Controllers/Api/Teacher/PortalController.php',
    'app/Console/Commands/ImportGrossSalary.php',
    'database/migrations/2026_12_16_160000_link_payroll_to_employee_records.php',
];
$views=[
    'hr-payroll/processing/gross-import.blade.php',
    'hr-payroll/processing/profiles.blade.php',
    'hr-payroll/processing/advances.blade.php',
    'hr-payroll/processing/adjustments.blade.php',
    'hr-payroll/phase3/paid-days.blade.php',
];
if (!function_exists('exec')) { fwrite(STDERR,"PHP exec is not available; lint files manually.\n"); exit(1); }
$lint=static function(string $path,string $label): bool {
    $output=[];$code=0;
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1',$output,$code);
    echo ($code===0?'PASS ':'FAIL ').$label."\n";
    if($code!==0) echo implode("\n",$output)."\n";
    return $code===0;
};
$ok=true;
foreach($files as $file) $ok=$lint($root.'/'.$file,$file)&&$ok;
foreach($views as $view) {
    $temp=tempnam(sys_get_temp_dir(),'p1c');
    try {
        $compiled=$app->make('blade.compiler')->compileString(file_get_contents($root.'/resources/views/'.$view));
        file_put_contents($temp,$compiled);
        $ok=$lint($temp,$view)&&$ok;
    } catch(Throwable $e) { echo 'FAIL '.$view.': '.$e->getMessage()."\n";$ok=false; }
    finally { @unlink($temp); }
}
exit($ok?0:1);
