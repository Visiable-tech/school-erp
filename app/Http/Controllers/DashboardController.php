<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private function has(string $table, array $columns = []): bool
    {
        if (!Schema::hasTable($table)) return false;
        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) return false;
        }
        return true;
    }

    private function firstColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $column) {
            if (Schema::hasColumn($table, $column)) return $column;
        }
        return null;
    }

    private function scoped(string $table, int $schoolId)
    {
        return DB::table($table)->where($table . '.school_id', $schoolId);
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $schoolId = (int) auth()->user()->school_id;
        if (auth()->user()->hasRole("Super Admin")) {
            abort_unless($schoolId > 0, 403);
            return $this->commandCentre($request, $schoolId);
        }
        $today = Carbon::today(config('app.timezone', 'Asia/Kolkata'));
        $startMonth = $today->copy()->startOfMonth()->toDateString();
        $endMonth = $today->copy()->endOfMonth()->toDateString();
        $totalStudents = Student::where('school_id', $schoolId)->count();

        $year = null;
        if ($this->has('academic_years', ['school_id', 'name'])) {
            $query = $this->scoped('academic_years', $schoolId);
            if (Schema::hasColumn('academic_years', 'status')) $query->where('status', 1);
            $year = $query->orderByDesc('id')->first();
        }
        $yearId = $year->id ?? null;
        $yearName = $year->name ?? 'No academic year configured';

        $enrolledStudents = null;
        if ($this->has('student_enrollments', ['school_id', 'student_id'])) {
            $q = $this->scoped('student_enrollments', $schoolId);
            if ($yearId && Schema::hasColumn('student_enrollments', 'academic_year_id')) $q->where('academic_year_id', $yearId);
            if (Schema::hasColumn('student_enrollments', 'is_current')) $q->where('is_current', 1);
            $enrolledStudents = $q->distinct()->count('student_id');
        }

        $totalClasses = $this->has('school_classes', ['school_id']) ? $this->scoped('school_classes', $schoolId)->count() : null;
        $totalSections = $this->has('sections', ['school_id']) ? $this->scoped('sections', $schoolId)->count() : null;
        $totalUsers = $this->has('users', ['school_id']) ? $this->scoped('users', $schoolId)->count() : null;

        $classDistribution = collect();
        if ($this->has('student_enrollments', ['school_id', 'student_id', 'school_class_id']) && $this->has('school_classes', ['id', 'name'])) {
            $q = DB::table('student_enrollments')->where('student_enrollments.school_id', $schoolId)
                ->join('school_classes', 'school_classes.id', '=', 'student_enrollments.school_class_id')
                ->select('school_classes.name', DB::raw('COUNT(DISTINCT student_enrollments.student_id) AS total'));
            if ($yearId && Schema::hasColumn('student_enrollments', 'academic_year_id')) $q->where('student_enrollments.academic_year_id', $yearId);
            if (Schema::hasColumn('student_enrollments', 'is_current')) $q->where('student_enrollments.is_current', 1);
            $classDistribution = $q->groupBy('school_classes.id', 'school_classes.name')->orderBy('school_classes.name')->get();
        }

        $attendance = null;
        foreach (['student_attendances', 'student_attendance', 'attendances'] as $table) {
            if (!$this->has($table, ['school_id', 'student_id'])) continue;
            $dateCol = $this->firstColumn($table, ['attendance_date', 'date']);
            $statusCol = $this->firstColumn($table, ['attendance_status', 'status']);
            if (!$dateCol || !$statusCol) continue;
            $q = $this->scoped($table, $schoolId)->whereDate($dateCol, $today->toDateString());
            $records = $q->select('student_id', $statusCol)->get()->unique('student_id');
            $attendance = ['present' => 0, 'absent' => 0, 'late' => 0, 'recorded' => $records->count()];
            foreach ($records as $record) {
                $status = strtolower(trim((string) $record->{$statusCol}));
                if (in_array($status, ['present', 'p', '1'], true)) $attendance['present']++;
                elseif (in_array($status, ['absent', 'a', '0'], true)) $attendance['absent']++;
                elseif (in_array($status, ['late', 'l'], true)) $attendance['late']++;
            }
            break;
        }

        // Finance tables/columns vary across ERP installations. Never invent amounts.
        $collections = null;
        $collectionSource = null;
        foreach (['fee_collections', 'fee_payments', 'fee_transactions'] as $table) {
            if (!$this->has($table, ['school_id'])) continue;
            $amount = $this->firstColumn($table, ['amount_paid', 'paid_amount', 'amount', 'total_amount']);
            $date = $this->firstColumn($table, ['payment_date', 'collection_date', 'paid_at', 'created_at']);
            if (!$amount || !$date) continue;
            $collectionSource = compact('table', 'amount', 'date');
            $collections = (float) $this->scoped($table, $schoolId)->whereBetween(DB::raw("DATE(`$date`)"), [$startMonth, $endMonth])->sum($amount);
            break;
        }

        $expenses = null;
        $expenseSource = null;
        foreach (['expenses', 'school_expenses'] as $table) {
            if (!$this->has($table, ['school_id'])) continue;
            $amount = $this->firstColumn($table, ['amount', 'total_amount']);
            $date = $this->firstColumn($table, ['expense_date', 'date', 'created_at']);
            if (!$amount || !$date) continue;
            $expenseSource = compact('table', 'amount', 'date');
            $expenses = (float) $this->scoped($table, $schoolId)->whereBetween(DB::raw("DATE(`$date`)"), [$startMonth, $endMonth])->sum($amount);
            break;
        }

        $months = [];
        $monthlyCollections = [];
        $monthlyExpenses = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $today->copy()->startOfMonth()->subMonths($i);
            $months[] = $month->format('M y');
            $monthStart = $month->toDateString();
            $monthEnd = $month->copy()->endOfMonth()->toDateString();
            $monthlyCollections[] = $collectionSource
                ? (float) $this->scoped($collectionSource['table'], $schoolId)
                    ->whereBetween(DB::raw('DATE(`' . $collectionSource['date'] . '`)'), [$monthStart, $monthEnd])
                    ->sum($collectionSource['amount'])
                : null;
            $monthlyExpenses[] = $expenseSource
                ? (float) $this->scoped($expenseSource['table'], $schoolId)
                    ->whereBetween(DB::raw('DATE(`' . $expenseSource['date'] . '`)'), [$monthStart, $monthEnd])
                    ->sum($expenseSource['amount'])
                : null;
        }

        $events = collect();
        if ($this->has('school_calendar_events', ['school_id'])) {
            $dateCol = $this->firstColumn('school_calendar_events', ['event_date', 'start_date', 'start_at', 'date']);
            $titleCol = $this->firstColumn('school_calendar_events', ['title', 'event_name', 'name']);
            if ($dateCol && $titleCol) {
                $events = $this->scoped('school_calendar_events', $schoolId)
                    ->whereDate($dateCol, '>=', $today->toDateString())
                    ->orderBy($dateCol)->limit(8)->get()
                    ->map(fn ($event) => [
                        'title' => $event->{$titleCol},
                        'date' => Carbon::parse($event->{$dateCol})->format('d M Y'),
                    ]);
            }
        }

        return view('dashboard', compact(
            'totalStudents', 'yearName', 'enrolledStudents', 'totalClasses', 'totalSections',
            'totalUsers', 'classDistribution', 'attendance', 'collections', 'expenses',
            'months', 'monthlyCollections', 'monthlyExpenses', 'events'
        ));
    }
    private function commandCentre($request, int $school)
    {
        $years = $this->scoped('academic_years', $school)->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $year = $request->filled('year_id') ? $years->firstWhere('id', (int)$request->query('year_id')) : $years->first();
        abort_if($request->filled('year_id') && !$year, 404);
        $id = $year->id ?? 0;
        $en = $this->scoped('student_enrollments', $school)->where('student_enrollments.academic_year_id',$id)->where('student_enrollments.status',1)->where('student_enrollments.enrollment_status','active');
        $students = (clone $en)->distinct()->count('student_id');
        $classes = (clone $en)->distinct()->count('school_class_id');
        $sections = (clone $en)->select('school_class_id','section_id')->distinct()->get()->count();
        $distribution = (clone $en)->join('students as s',function($j){$j->on('s.id','=','student_enrollments.student_id')->on('s.school_id','=','student_enrollments.school_id');})->join('school_classes as c',function($j){$j->on('c.id','=','student_enrollments.school_class_id')->on('c.school_id','=','student_enrollments.school_id');})->selectRaw("c.id,c.name,c.sort_order, COUNT(DISTINCT CASE WHEN LOWER(s.gender) IN ('male','boy','m') THEN s.id END) boys, COUNT(DISTINCT CASE WHEN LOWER(s.gender) IN ('female','girl','f') THEN s.id END) girls, COUNT(DISTINCT s.id) total")->groupBy('c.id','c.name','c.sort_order')->orderBy('c.sort_order')->get();
        $boys=$distribution->sum('boys'); $girls=$distribution->sum('girls');
        $count = fn($table) => $this->has($table,['school_id']) ? $this->scoped($table,$school)->count() : null;
        $employees=$count('erp_employees'); $routes=$count('transport_routes'); $items=$count('inv_items');
        $stock=$this->has('inv_balances',['school_id','quantity','unit_cost']) ? $this->scoped('inv_balances',$school)->selectRaw('COALESCE(SUM(quantity*unit_cost),0) total')->value('total') : null;
        $dues=$this->scoped('student_fee_dues',$school)->where('academic_year_id',$id)->where('status',1);
        $finance=(clone $dues)->selectRaw('COALESCE(SUM(payable_amount),0) demand, COALESCE(SUM(paid_amount),0) paid, COALESCE(SUM(balance_amount),0) outstanding')->first();
        $receipts=$this->scoped('fee_collections',$school)->where('academic_year_id',$id)->where('status','posted');
        $monthly=(clone $receipts)->selectRaw("DATE_FORMAT(payment_date,'%Y-%m') month_key,SUM(total_amount) total")->groupBy('month_key')->orderBy('month_key')->pluck('total','month_key');
        $months=[]; $values=[];
        if($year){$start=Carbon::parse($year->start_date)->startOfMonth();$end=Carbon::parse($year->end_date)->startOfMonth();for($i=0;$i<24 && $start->lte($end);$i++,$start->addMonth()){ $months[]=$start->format('M y');$values[]=(float)($monthly[$start->format('Y-m')]??0);}}
        $admissions=(clone $en)->join('students as s','s.id','=','student_enrollments.student_id')->where('s.school_id',$school)->whereBetween('s.admission_date',[$year->start_date??'1900-01-01',$year->end_date??'1900-01-01'])->distinct()->count('s.id');
        $pipeline=[]; foreach(['Enquiries'=>'admission_enquiries','Applications'=>'admission_applications','Candidates'=>'admission_candidates'] as $label=>$table){$pipeline[$label]=$this->has($table,['school_id','academic_year_id'])?$this->scoped($table,$school)->where('academic_year_id',$id)->count():null;}
        $pipeline['New enrolled admissions']=$admissions;
        $ass=DB::table('teacher_assessments as a')->join('teacher_assignments as t','t.id','=','a.teacher_assignment_id')->where('a.school_id',$school)->where('t.school_id',$school)->where('t.academic_year_id',$id);
        $terms=(clone $ass)->whereNotNull('a.term')->distinct()->orderBy('a.term')->pluck('a.term'); $term=(string)$request->query('term',''); abort_if($term!==''&&!$terms->contains($term),422); if($term!=='')$ass->where('a.term',$term);
        $score=(clone $ass)->join('teacher_assessment_marks as m','m.assessment_id','=','a.id')->join('student_enrollments as e','e.id','=','m.student_enrollment_id')->where('e.school_id',$school)->where('e.academic_year_id',$id)->whereColumn('e.school_class_id','t.school_class_id')->whereColumn('e.section_id','t.section_id')->where('a.max_marks','>',0)->whereNotNull('m.marks')->selectRaw('AVG(100*m.marks/a.max_marks) score')->value('score');
        $visitors=$this->has('front_office_visits',['school_id','visit_date'])?$this->scoped('front_office_visits',$school)->whereDate('visit_date',now()->toDateString())->count():null;
        $overdue=(clone $dues)->where('balance_amount','>',0)->where('due_date','<',now()->subDays(30)->toDateString())->distinct()->count('student_id');
        $schoolName=DB::table('schools')->where('id',$school)->value('school_name');
        return view('command-centre',compact('years','year','students','classes','sections','distribution','boys','girls','employees','routes','items','stock','finance','months','values','admissions','pipeline','terms','term','score','visitors','overdue','schoolName'));
    }
}
