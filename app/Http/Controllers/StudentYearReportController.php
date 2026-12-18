<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentYearReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->status && $user->school_id, 403);
        $school = (int) $user->school_id;

        $filters = $request->validate([
            'basis' => ['nullable', Rule::in(['enrollment', 'admission'])],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school)],
            'school_class_id' => ['nullable', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $school)],
            'search' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', Rule::in(['csv'])],
        ]);

        $basis = $filters['basis'] ?? 'enrollment';
        $years = DB::table('academic_years')->where('school_id', $school)->orderByDesc('start_date')->orderByDesc('id')->get();
        $classes = DB::table('school_classes')->where('school_id', $school)->orderBy('name')->get();
        $year = isset($filters['academic_year_id'])
            ? $years->firstWhere('id', (int) $filters['academic_year_id'])
            : ($years->firstWhere('is_current', 1) ?? $years->first());
        abort_unless($year, 422, 'No academic year is configured for this school.');

        $schoolCode = strtoupper(trim((string) DB::table('schools')->where('id', $school)->value('school_code')));
        $yearStart = substr((string) $year->start_date, 0, 4);
        $admissionPrefix = null;
        $query = DB::table('students as s')->where('s.school_id', $school);

        if ($basis === 'admission') {
            if (!preg_match('/^[A-Z0-9]+$/D', $schoolCode) || !preg_match('/^20[0-9]{2}$/D', $yearStart)) {
                throw ValidationException::withMessages(['basis' => 'A valid school code and session start year are required for Admission Year reporting.']);
            }

            $admissionPrefix = $schoolCode.substr($yearStart, -2);

            // Existing admission numbers encode the original session, including
            // advance admissions. Do not infer admission year from enrollment date.
            $query->whereRaw('UPPER(TRIM(s.admission_no)) REGEXP ?', ['^'.$admissionPrefix.'[0-9]{3,}$']);

            // Show one row per admitted student. Display the current enrollment,
            // where recorded, without inventing historical class/section details.
            $current = DB::table('student_enrollments')
                ->where('school_id', $school)->where('is_current', 1)
                ->groupBy('student_id')->selectRaw('student_id, MAX(id) AS enrollment_id');
            $query->leftJoinSub($current, 'ce', function ($join) {
                $join->on('ce.student_id', '=', 's.id');
            })->leftJoin('student_enrollments as e', function ($join) {
                $join->on('e.id', '=', 'ce.enrollment_id')->on('e.student_id', '=', 's.id')->on('e.school_id', '=', 's.school_id');
            });
        } else {
            // Include historical enrollments even when is_current=0.
            $query->join('student_enrollments as e', function ($join) {
                $join->on('e.student_id', '=', 's.id')->on('e.school_id', '=', 's.school_id');
            })->where('e.academic_year_id', $year->id);
        }

        $query->leftJoin('academic_years as ey', function ($join) {
            $join->on('ey.id', '=', 'e.academic_year_id')->on('ey.school_id', '=', 's.school_id');
        })->leftJoin('school_classes as c', function ($join) {
            $join->on('c.id', '=', 'e.school_class_id')->on('c.school_id', '=', 's.school_id');
        })->leftJoin('sections as sec', function ($join) {
            $join->on('sec.id', '=', 'e.section_id')->on('sec.school_id', '=', 's.school_id')
                ->on('sec.academic_year_id', '=', 'e.academic_year_id')->on('sec.school_class_id', '=', 'e.school_class_id');
        });

        if (!empty($filters['school_class_id'])) {
            $query->where('e.school_class_id', $filters['school_class_id']);
        }
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('s.student_name', 'like', '%'.$search.'%')
                    ->orWhere('s.admission_no', 'like', '%'.$search.'%')
                    ->orWhere('e.roll_no', 'like', '%'.$search.'%');
            });
        }

        $query->select('s.id as student_id', 's.student_name', 's.admission_no', 's.admission_date', 's.gender',
            's.status as student_status', 'e.id as enrollment_id', 'ey.name as enrollment_year',
            'c.name as class_name', 'sec.name as section_name', 'e.roll_no', 'e.enrollment_status')
            ->orderBy('s.student_name')->orderBy('s.id')->orderBy('e.id');

        if (($filters['format'] ?? '') === 'csv') {
            $filename = 'student-'.$basis.'-year-'.preg_replace('/[^0-9A-Za-z_-]/', '-', $year->name).'.csv';
            return response()->streamDownload(function () use ($query, $basis, $year) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, ['Admission No.', 'Student Name', 'Gender', 'Admission Date',
                    $basis === 'admission' ? 'Admission Year (from admission no.)' : 'Selected Enrollment Year',
                    $basis === 'admission' ? 'Current Enrollment Year' : 'Enrollment Year',
                    'Class', 'Section', 'Roll No.', 'Student Status', 'Enrollment Status']);
                foreach ($query->cursor() as $row) {
                    $values = [$row->admission_no, $row->student_name, $row->gender, $row->admission_date,
                        $year->name, $row->enrollment_year, $row->class_name, $row->section_name,
                        $row->roll_no, $row->student_status ? 'Active' : 'Inactive', $row->enrollment_status];
                    // Prevent spreadsheet formulas in user-supplied identifiers/names.
                    fputcsv($file, array_map(static fn ($v) => is_string($v) && preg_match('/^[\s]*[=+@-]/u', $v) ? "'".$v : $v, $values));
                }
                fclose($file);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $rows = $query->paginate(30)->withQueryString();
        return view('students.year-report', compact('basis', 'years', 'classes', 'year', 'filters', 'rows', 'admissionPrefix'));
    }
}
