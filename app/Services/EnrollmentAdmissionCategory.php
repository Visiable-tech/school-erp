<?php
namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

class EnrollmentAdmissionCategory
{
    public static function resolve(StudentEnrollment $enrollment): ?string
    {
        $year = AcademicYear::where('school_id', $enrollment->school_id)
            ->findOrFail($enrollment->academic_year_id);
        $student = Student::where('school_id', $enrollment->school_id)
            ->findOrFail($enrollment->student_id);
        // Historical enrollment is stronger evidence than admission date.
        $prior = DB::table('student_enrollments as e')
            ->join('academic_years as y', 'y.id', '=', 'e.academic_year_id')
            ->where('e.school_id', $enrollment->school_id)
            ->where('y.school_id', $enrollment->school_id)
            ->where('e.student_id', $student->id)
            ->where('y.end_date', '<', $year->start_date->toDateString())->exists();
        if ($prior) return 'existing';
        // Explicit new category is supplied only by the two admission workflows.
        if (!$enrollment->exists && $enrollment->admission_category === 'new') return 'new';
        if ($student->admission_application_id && DB::table('admission_applications')
            ->where('id', $student->admission_application_id)
            ->where('school_id', $enrollment->school_id)
            ->where('academic_year_id', $year->id)->exists()) return 'new';
        $date = $student->admission_date;
        if ($date && $date->betweenIncluded($year->start_date, $year->end_date)) return 'new';
        // Pre-session admission and incomplete imported history are ambiguous.
        return null;
    }
}
