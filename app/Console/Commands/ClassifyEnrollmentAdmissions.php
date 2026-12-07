<?php
namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\StudentEnrollment;
use App\Services\EnrollmentAdmissionCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClassifyEnrollmentAdmissions extends Command
{
    protected $signature = 'erp:classify-admissions {school} {year} {--apply : Persist unambiguous categories}';
    protected $description = 'Preview or classify unclassified enrollments for one school and academic year';

    public function handle(): int
    {
        $year = AcademicYear::where('school_id', $this->argument('school'))->findOrFail($this->argument('year'));
        $counts = ['new'=>0,'existing'=>0,'review'=>0,'skipped'=>0];
        StudentEnrollment::where('school_id', $year->school_id)->where('academic_year_id', $year->id)
            ->whereNull('admission_category')->chunkById(200, function ($rows) use (&$counts) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row, &$counts) {
                        $e = StudentEnrollment::whereKey($row->id)->lockForUpdate()->first();
                        if (!$e || $e->admission_category !== null) { $counts['skipped']++; return; }
                        if ($e->feeAssignments()->exists() || $e->feeDues()->exists()) {
                            $counts['review']++; $this->warn("Enrollment {$e->id}: existing fee records; manual review"); return;
                        }
                        $category = EnrollmentAdmissionCategory::resolve($e);
                        if (!$category) { $counts['review']++; $this->warn("Enrollment {$e->id}: insufficient evidence"); return; }
                        $counts[$category]++;
                        if ($this->option('apply')) $e->update(['admission_category'=>$category]);
                    });
                }
            });
        $this->info(($this->option('apply') ? 'Applied' : 'Preview only').' — '.json_encode($counts));
        return self::SUCCESS;
    }
}
