<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!function_exists('exec')) {fwrite(STDERR,"PHP exec unavailable; lint files manually.\n");exit(1);}
$files=['app/Services/MonthlyPayrollService.php','app/Http/Controllers/AccountPaidDaysController.php','app/Http/Controllers/AccountSalaryController.php','app/Http/Controllers/HrPayrollProcessingController.php','routes/accounts_salary.php','database/seeders/AccountsPaidDaysPermissionSeeder.php'];
$views=['accounts/salary.blade.php','accounts/salary-paid-days-preview.blade.php'];
$lint=static function($path,$label){
    $out=[];$code=0;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1',$out,$code);
    echo ($code===0?'PASS ':'FAIL ').$label."\n";
    if($code!==0) echo implode("\n",$out)."\n";
    return $code===0;
};
$ok=true;
foreach($files as $file) $ok=$lint($root.'/'.$file,$file)&&$ok;
foreach($views as $view) {
    $temp=tempnam(sys_get_temp_dir(),'p1d');
    try {
        file_put_contents($temp,$app->make('blade.compiler')->compileString(file_get_contents($root.'/resources/views/'.$view)));
        $ok=$lint($temp,$view)&&$ok;
    }catch(Throwable $e){echo 'FAIL '.$view.': '.$e->getMessage()."\n";$ok=false;}
    finally{@unlink($temp);}
}
$service=new App\Services\MonthlyPayrollService();
$temp=tempnam(sys_get_temp_dir(),'p1d_csv');
try {
    file_put_contents($temp,"Employee ID,Paid Days\nDWPS001,26\nDWPS002,25.5\nDWPS003,0\n");
    $parsed=$service->readPaidDays($temp,26);
    if($parsed!==['DWPS001'=>'26.00','DWPS002'=>'25.50','DWPS003'=>'0.00']) throw new RuntimeException('Unexpected parser result.');
    foreach(["Employee ID,Paid Days\nDWPS001,27\n","Employee ID,Paid Days\nDWPS001,26\nDWPS001,25\n","Employee ID,Paid Days\nDWPS001,\n"] as $invalid){
        file_put_contents($temp,$invalid);
        $rejected=false;
        try{$service->readPaidDays($temp,26);}catch(RuntimeException $e){$rejected=true;}
        if(!$rejected) throw new RuntimeException('Invalid CSV accepted.');
    }
    echo "PASS CSV parsing and rejection cases\n";
}catch(Throwable $e){echo 'FAIL CSV: '.$e->getMessage()."\n";$ok=false;}
finally{@unlink($temp);}
exit($ok?0:1);
