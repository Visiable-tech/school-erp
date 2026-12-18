<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AcademicYear;
use App\Models\StudentEnrollment;
use App\Services\EnrollmentAdmissionCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function check($condition, $description) {
    if (!$condition) throw new RuntimeException('FAIL: '.$description);
    echo 'PASS: '.$description.PHP_EOL;
}

try {
    if (!function_exists('exec')) throw new RuntimeException('PHP exec unavailable; run php -l manually.');
    foreach (['app/Http/Controllers/DirectStudentAdmissionController.php','app/Services/EnrollmentAdmissionCategory.php'] as $file) {
        passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/'.$file), $status);
        check($status === 0, $file);
    }
    $temp = tempnam(sys_get_temp_dir(), 'directblade');
    try {
        file_put_contents($temp, $app->make('blade.compiler')->compileString(file_get_contents($root.'/resources/views/students/create.blade.php')));
        passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($temp), $status);
        check($status === 0, 'Compiled Add Student Blade');
    } finally { unlink($temp); }

    $current = new AcademicYear(['start_date'=>'2026-04-01','end_date'=>'2027-03-31']);
    $next = new AcademicYear(['start_date'=>'2027-04-01','end_date'=>'2028-03-31']);
    $december = Carbon::parse('2026-12-18');
    check(EnrollmentAdmissionCategory::forDirectAdmission($current,$december) === 'existing', 'Current session existing');
    check(EnrollmentAdmissionCategory::forDirectAdmission($next,$december) === 'new', 'Upcoming session new');
    check(EnrollmentAdmissionCategory::forDirectAdmission($next,Carbon::parse('2027-03-31')) === 'new', 'Day before session starts');
    check(EnrollmentAdmissionCategory::forDirectAdmission($next,Carbon::parse('2027-04-01')) === 'existing', 'On session start day');
    check(EnrollmentAdmissionCategory::forDirectAdmission($current,Carbon::parse('2027-06-01')) === 'existing', 'Past session existing');

    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('Enable pdo_sqlite to run isolated enrollment tests.');
    }
    config(['database.connections.admission_category_test' => [
        'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true,
    ], 'database.default'=>'admission_category_test', 'automatic_fees.enabled'=>false]);
    $db = DB::connection('admission_category_test');
    $schema = $db->getSchemaBuilder();
    $schema->create('academic_years', function ($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->date('start_date'); $t->date('end_date');
    });
    $schema->create('students', function ($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->unsignedBigInteger('admission_application_id')->nullable(); $t->date('admission_date')->nullable();
    });
    $schema->create('student_enrollments', function ($t) {
        $t->id(); $t->unsignedBigInteger('school_id'); $t->unsignedBigInteger('student_id');
        $t->unsignedBigInteger('academic_year_id'); $t->string('admission_category')->nullable(); $t->timestamps();
        $t->unique(['student_id','academic_year_id']);
    });
    $db->table('academic_years')->insert([
        ['id'=>1,'school_id'=>1,'start_date'=>'2026-04-01','end_date'=>'2027-03-31'],
        ['id'=>2,'school_id'=>1,'start_date'=>'2027-04-01','end_date'=>'2028-03-31'],
    ]);
    $db->table('students')->insert([
        ['id'=>10,'school_id'=>1,'admission_date'=>'2026-12-18'],
        ['id'=>11,'school_id'=>1,'admission_date'=>'2026-12-18'],
        ['id'=>12,'school_id'=>1,'admission_date'=>'2026-12-18'],
    ]);
    $first = DB::transaction(fn()=>StudentEnrollment::create([
        'school_id'=>1,'student_id'=>10,'academic_year_id'=>1,
        'admission_category'=>EnrollmentAdmissionCategory::forDirectAdmission($current,$december),
    ]));
    check($first->fresh()->admission_category === 'existing', 'Model creating hook preserves explicit existing');
    $future = DB::transaction(fn()=>StudentEnrollment::create([
        'school_id'=>1,'student_id'=>11,'academic_year_id'=>2,
        'admission_category'=>EnrollmentAdmissionCategory::forDirectAdmission($next,$december),
    ]));
    check($future->fresh()->admission_category === 'new', 'Future session new despite earlier admission date');
    $promoted = DB::transaction(fn()=>StudentEnrollment::create([
        'school_id'=>1,'student_id'=>10,'academic_year_id'=>2,
    ]));
    check($promoted->fresh()->admission_category === 'existing', 'Prior enrollment promotion still existing');
    check($future->fresh()->admission_category === 'new', 'Stored category unchanged by new enrollment');
    $applicationStyle = DB::transaction(fn()=>StudentEnrollment::create([
        'school_id'=>1,'student_id'=>12,'academic_year_id'=>1,'admission_category'=>'new',
    ]));
    check($applicationStyle->fresh()->admission_category === 'new', 'Explicit new admission workflow remains new');
    echo "All checks passed on isolated SQLite. Verify real workflow on local database separately.".PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage().PHP_EOL);
    exit(1);
}
