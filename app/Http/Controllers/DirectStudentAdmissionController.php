<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\EnrollmentAdmissionCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\StudentImage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DirectStudentAdmissionController extends Controller
{
    public function create()
    {
        $schoolId = auth()->user()->school_id;

        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->where('status', 1)
            ->orderByDesc('start_date')
            ->get();

        $classes = SchoolClass::where('school_id', $schoolId)
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $currentAcademicYear = AcademicYear::where('school_id', $schoolId)
            ->where('status', 1)
            ->where('is_current', 1)
            ->first();

        $asOf = now();
        $admissionCategories = $academicYears->mapWithKeys(fn ($year) => [
            $year->id => EnrollmentAdmissionCategory::forDirectAdmission($year, $asOf),
        ]);

        return view('students.create', compact(
            'academicYears',
            'classes',
            'currentAcademicYear',
            'admissionCategories'
        ));
    }


    public function getSections(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        $request->validate([
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')
                    ->where(fn ($q) =>
                        $q->where('school_id', $schoolId)
                          ->where('status', 1)
                    ),
            ],

            'school_class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($q) =>
                        $q->where('school_id', $schoolId)
                          ->where('status', 1)
                    ),
            ],
        ]);

        $sections = Section::where('school_id', $schoolId)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('school_class_id', $request->school_class_id)
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'capacity']);

        return response()->json($sections);
    }


    public function store(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([


            'father_aadhaar_last4' => ['nullable','digits:4'],
            'father_nationality' => ['nullable','string','max:255'],
            'father_qualification' => ['nullable','string','max:255'],
            'father_organization' => ['nullable','string','max:255'],
            'father_work_address' => ['nullable','string','max:255'],
            'father_address' => ['nullable','string','max:255'],
            'father_city' => ['nullable','string','max:255'],
            'father_state' => ['nullable','string','max:255'],
            'father_pin_code' => ['nullable','regex:/^[0-9]{6}$/'],
            'father_alternate_mobile' => ['nullable','regex:/^[0-9+() -]{7,20}$/'],
            'mother_aadhaar_last4' => ['nullable','digits:4'],
            'mother_nationality' => ['nullable','string','max:255'],
            'mother_qualification' => ['nullable','string','max:255'],
            'mother_organization' => ['nullable','string','max:255'],
            'mother_work_address' => ['nullable','string','max:255'],
            'mother_address' => ['nullable','string','max:255'],
            'mother_city' => ['nullable','string','max:255'],
            'mother_state' => ['nullable','string','max:255'],
            'mother_pin_code' => ['nullable','regex:/^[0-9]{6}$/'],
            'mother_alternate_mobile' => ['nullable','regex:/^[0-9+() -]{7,20}$/'],
            'guardian_aadhaar_last4' => ['nullable','digits:4'],
            'guardian_nationality' => ['nullable','string','max:255'],
            'guardian_occupation' => ['nullable','string','max:255'],
            'guardian_email' => ['nullable','email','max:255'],
            'guardian_qualification' => ['nullable','string','max:255'],
            'guardian_address' => ['nullable','string','max:255'],
            'guardian_city' => ['nullable','string','max:255'],
            'guardian_state' => ['nullable','string','max:255'],
            'guardian_pin_code' => ['nullable','regex:/^[0-9]{6}$/'],
            'guardian_alternate_mobile' => ['nullable','regex:/^[0-9+() -]{7,20}$/'],

            'photos' => ['nullable','array'],
            'photos.student' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'photos.father' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'photos.mother' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'photos.parents' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'photos.guardian' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_mobile' => 'nullable|string|max:255',
            'emergency_contact_relation' => 'nullable|string|max:255',
            'student_aadhaar_last4' => 'nullable|digits:4',
            'birth_place' => 'nullable|string|max:255',
            'identification_mark' => 'nullable|string|max:255',
            'medical_allergies' => 'nullable|string|max:255',
            'medical_conditions' => 'nullable|string|max:255',
            'transport_required' => 'nullable|in:yes,no',
            'pickup_person_name' => 'nullable|string|max:255',
            'pickup_person_mobile' => 'nullable|string|max:255',

            'admission_date' => ['required', 'date'],

            'student_name' => [
                'required',
                'string',
                'max:150',
            ],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'gender' => [
                'nullable',
                Rule::in(['Male', 'Female', 'Other']),
            ],

            'blood_group' => ['nullable', 'string', 'max:20'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'mother_tongue' => ['nullable', 'string', 'max:100'],

            'father_name' => ['nullable', 'string', 'max:150'],
            'father_mobile' => ['nullable', 'string', 'max:20'],
            'father_email' => ['nullable', 'email', 'max:150'],
            'father_occupation' => ['nullable', 'string', 'max:150'],

            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_mobile' => ['nullable', 'string', 'max:20'],
            'mother_email' => ['nullable', 'email', 'max:150'],
            'mother_occupation' => ['nullable', 'string', 'max:150'],

            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'string', 'max:100'],
            'guardian_mobile' => ['nullable', 'string', 'max:20'],

            'present_address' => ['nullable', 'string'],
            'present_city' => ['nullable', 'string', 'max:100'],
            'present_state' => ['nullable', 'string', 'max:100'],
            'present_pin_code' => ['nullable', 'string', 'max:10'],

            'permanent_address' => ['nullable', 'string'],
            'permanent_city' => ['nullable', 'string', 'max:100'],
            'permanent_state' => ['nullable', 'string', 'max:100'],
            'permanent_pin_code' => ['nullable', 'string', 'max:10'],

            'previous_school' => ['nullable', 'string', 'max:200'],
            'previous_class' => ['nullable', 'string', 'max:100'],
            'previous_board' => ['nullable', 'string', 'max:100'],

            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')
                    ->where(fn ($q) =>
                        $q->where('school_id', $schoolId)
                          ->where('status', 1)
                    ),
            ],

            'school_class_id' => [
                'required',
                Rule::exists('school_classes', 'id')
                    ->where(fn ($q) =>
                        $q->where('school_id', $schoolId)
                          ->where('status', 1)
                    ),
            ],

            'section_id' => ['required', 'integer'],

            'roll_no' => [
                'nullable',
                'string',
                'max:50',
            ],
        ]);


        $section = Section::where('school_id', $schoolId)
            ->where('id', $validated['section_id'])
            ->where('academic_year_id', $validated['academic_year_id'])
            ->where('school_class_id', $validated['school_class_id'])
            ->where('status', 1)
            ->first();

        if (!$section) {
            throw ValidationException::withMessages([
                'section_id' =>
                    'The selected section does not belong to the selected academic year and class.',
            ]);
        }


        $student = DB::transaction(function () use (
            $validated,
            $schoolId,
            $section
        ) {

            School::whereKey($schoolId)
                ->lockForUpdate()
                ->firstOrFail();

            $selectedYear = AcademicYear::where('school_id', $schoolId)
                ->where('status', 1)
                ->whereKey($validated['academic_year_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $admissionCategory = EnrollmentAdmissionCategory::forDirectAdmission($selectedYear);

            $lockedSection = Section::whereKey($section->id)
                ->lockForUpdate()
                ->firstOrFail();


            /*
            |--------------------------------------------------------------------------
            | Capacity
            |--------------------------------------------------------------------------
            */

            if (
                $lockedSection->capacity !== null
                && $lockedSection->capacity > 0
            ) {

                $currentCount = StudentEnrollment::where('school_id', $schoolId)
                    ->where('academic_year_id', $validated['academic_year_id'])
                    ->where('school_class_id', $validated['school_class_id'])
                    ->where('section_id', $lockedSection->id)
                    ->where('enrollment_status', 'active')
                    ->where('status', 1)
                    ->count();

                if ($currentCount >= $lockedSection->capacity) {
                    throw ValidationException::withMessages([
                        'section_id' =>
                            'The selected section has reached its maximum capacity.',
                    ]);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Roll Number
            |--------------------------------------------------------------------------
            */

            if (!empty($validated['roll_no'])) {

                $rollExists = StudentEnrollment::where('school_id', $schoolId)
                    ->where('academic_year_id', $validated['academic_year_id'])
                    ->where('school_class_id', $validated['school_class_id'])
                    ->where('section_id', $lockedSection->id)
                    ->where('roll_no', $validated['roll_no'])
                    ->exists();

                if ($rollExists) {
                    throw ValidationException::withMessages([
                        'roll_no' =>
                            'This roll number already exists in the selected section.',
                    ]);
                }
            }


            $admissionNo = app(\App\Services\AdmissionNumberGenerator::class)->generate(
                $schoolId,
                (int) $validated['academic_year_id']
            );


            $student = Student::create([

                'school_id' => $schoolId,

                'admission_application_id' => null,

                'admission_no' => $admissionNo,

                'admission_date' => $validated['admission_date'],

                'student_name' => $validated['student_name'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'blood_group' => $validated['blood_group'] ?? null,
                'nationality' => $validated['nationality'] ?? 'Indian',
                'religion' => $validated['religion'] ?? null,
                'category' => $validated['category'] ?? null,
                'mother_tongue' => $validated['mother_tongue'] ?? null,

                'father_name' => $validated['father_name'] ?? null,
                'father_mobile' => $validated['father_mobile'] ?? null,
                'father_email' => $validated['father_email'] ?? null,
                'father_occupation' => $validated['father_occupation'] ?? null,

                'mother_name' => $validated['mother_name'] ?? null,
                'mother_mobile' => $validated['mother_mobile'] ?? null,
                'mother_email' => $validated['mother_email'] ?? null,
                'mother_occupation' => $validated['mother_occupation'] ?? null,

                'guardian_name' => $validated['guardian_name'] ?? null,
                'guardian_relation' => $validated['guardian_relation'] ?? null,
                'guardian_mobile' => $validated['guardian_mobile'] ?? null,

                'present_address' => $validated['present_address'] ?? null,
                'present_city' => $validated['present_city'] ?? null,
                'present_state' => $validated['present_state'] ?? null,
                'present_pin_code' => $validated['present_pin_code'] ?? null,

                'permanent_address' => $validated['permanent_address'] ?? null,
                'permanent_city' => $validated['permanent_city'] ?? null,
                'permanent_state' => $validated['permanent_state'] ?? null,
                'permanent_pin_code' => $validated['permanent_pin_code'] ?? null,

                'previous_school' => $validated['previous_school'] ?? null,
                'previous_class' => $validated['previous_class'] ?? null,
                'previous_board' => $validated['previous_board'] ?? null,

                'created_by' => auth()->id(),

                'status' => true,
            ]);


            StudentEnrollment::create([
                'admission_category' => $admissionCategory,

                'school_id' => $schoolId,

                'student_id' => $student->id,

                'academic_year_id' =>
                    $validated['academic_year_id'],

                'school_class_id' =>
                    $validated['school_class_id'],

                'section_id' =>
                    $lockedSection->id,

                'roll_no' =>
                    $validated['roll_no'] ?? null,

                'enrollment_status' =>
                    'active',

                'enrollment_date' =>
                    $validated['admission_date'],

                'is_current' =>
                    true,

                'status' =>
                    true,
            ]);


            return $student;
        });



        // Optional student/family images. The existing StudentImage model is reused.
        // If storage fails, admission remains saved; the error is logged for follow-up.
        foreach (['student','father','mother','parents','guardian'] as $type) {
            if (!$request->hasFile("photos.$type")) continue;
            try {
                $path = $request->file("photos.$type")
                    ->store("students/images/{$student->id}", 'public');
                StudentImage::updateOrCreate(
                    ['school_id'=>$schoolId,'student_id'=>$student->id,'image_type'=>$type],
                    ['image_path'=>$path,'created_by'=>auth()->id()]
                );
                if ($type === 'student') $student->update(['student_photo'=>$path]);
            } catch (\Throwable $e) {
                \Log::error('Student admission image upload failed', [
                    'student_id'=>$student->id,'type'=>$type,'error'=>$e->getMessage()
                ]);
            }
        }

        DB::table('student_admission_extra_details')->updateOrInsert(
            ['school_id'=>$schoolId,'student_id'=>$student->id],
            ['emergency_contact_name'=>$validated['emergency_contact_name']??null,'emergency_contact_mobile'=>$validated['emergency_contact_mobile']??null,'emergency_contact_relation'=>$validated['emergency_contact_relation']??null,'student_aadhaar_last4'=>$validated['student_aadhaar_last4']??null,'birth_place'=>$validated['birth_place']??null,'identification_mark'=>$validated['identification_mark']??null,'medical_allergies'=>$validated['medical_allergies']??null,'medical_conditions'=>$validated['medical_conditions']??null,'transport_required'=>$validated['transport_required']??null,'pickup_person_name'=>$validated['pickup_person_name']??null,'pickup_person_mobile'=>$validated['pickup_person_mobile']??null,'father_aadhaar_last4'=>$validated['father_aadhaar_last4']??null,'father_nationality'=>$validated['father_nationality']??null,'father_qualification'=>$validated['father_qualification']??null,'father_organization'=>$validated['father_organization']??null,'father_work_address'=>$validated['father_work_address']??null,'father_address'=>$validated['father_address']??null,'father_city'=>$validated['father_city']??null,'father_state'=>$validated['father_state']??null,'father_pin_code'=>$validated['father_pin_code']??null,'father_alternate_mobile'=>$validated['father_alternate_mobile']??null,'mother_aadhaar_last4'=>$validated['mother_aadhaar_last4']??null,'mother_nationality'=>$validated['mother_nationality']??null,'mother_qualification'=>$validated['mother_qualification']??null,'mother_organization'=>$validated['mother_organization']??null,'mother_work_address'=>$validated['mother_work_address']??null,'mother_address'=>$validated['mother_address']??null,'mother_city'=>$validated['mother_city']??null,'mother_state'=>$validated['mother_state']??null,'mother_pin_code'=>$validated['mother_pin_code']??null,'mother_alternate_mobile'=>$validated['mother_alternate_mobile']??null,'guardian_aadhaar_last4'=>$validated['guardian_aadhaar_last4']??null,'guardian_nationality'=>$validated['guardian_nationality']??null,'guardian_occupation'=>$validated['guardian_occupation']??null,'guardian_email'=>$validated['guardian_email']??null,'guardian_qualification'=>$validated['guardian_qualification']??null,'guardian_address'=>$validated['guardian_address']??null,'guardian_city'=>$validated['guardian_city']??null,'guardian_state'=>$validated['guardian_state']??null,'guardian_pin_code'=>$validated['guardian_pin_code']??null,'guardian_alternate_mobile'=>$validated['guardian_alternate_mobile']??null,'created_at'=>now(),'updated_at'=>now()]
        );

        return redirect()
            ->route('students.show', $student)
            ->with(
                'success',
                'Student admitted successfully. Admission No: '
                . $student->admission_no
            );
    }


}
