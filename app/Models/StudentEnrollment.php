<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $enrollment) {
            $enrollment->admission_category = \App\Services\EnrollmentAdmissionCategory::resolve($enrollment);
        });
        static::saved(function (self $enrollment) {
            if (!$enrollment->wasRecentlyCreated && !$enrollment->wasChanged(['admission_category','section_id','school_class_id','status','enrollment_status'])) return;
            $id = (int) $enrollment->id;
            $school = (int) $enrollment->school_id;
            $actor = auth()->id();
            \Illuminate\Support\Facades\DB::afterCommit(function () use ($id,$school,$actor) {
                if (config('automatic_fees.enabled', false)) app(\App\Services\AutomaticFeeCompilation::class)->run($school,$id,$actor);
            });
        });
    }

    protected $fillable = [

        'school_id',
        'student_id',
        'academic_year_id',
        'school_class_id',
        'section_id',
        'student_type_id',
        'admission_category',
        'promotion_status_id',

        'roll_no',

        'enrollment_status',
        'enrollment_date',

        'is_current',
        'status',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'is_current' => 'boolean',
        'status' => 'boolean',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function attendances()
    {
        return $this->hasMany(
            StudentAttendance::class,
            'student_enrollment_id'
        );
    }

    public function feeAssignments()
    {
        return $this->hasMany(
            StudentFeeAssignment::class,
            'student_enrollment_id'
        );
    }

    public function feeDues()
    {
        return $this->hasMany(
            StudentFeeDue::class,
            'student_enrollment_id'
        );
    }

    public function feeCollections()
    {
        return $this->hasMany(
            FeeCollection::class,
            'student_enrollment_id'
        );
    }

    public function studentType()
    {
        return $this->belongsTo(
            StudentType::class
        );
    }  
    
    public function promotionStatus()
    {
        return $this->belongsTo(
            PromotionStatus::class
        );
    }
    
}