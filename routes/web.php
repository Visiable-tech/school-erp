<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\WingController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\ClassSubjectController;
use App\Http\Controllers\SectionGroupController;
use App\Http\Controllers\CalendarEventTypeController;
use App\Http\Controllers\SchoolCalendarController;

use App\Http\Controllers\AdmissionSessionController;
use App\Http\Controllers\AdmissionEnquiryController;
use App\Http\Controllers\AdmissionFollowupController;
use App\Http\Controllers\AdmissionApplicationController;
use App\Http\Controllers\AdmissionApplicationDocumentController;
use App\Http\Controllers\AdmissionApplicationReviewController;
use App\Http\Controllers\AdmissionBoardController;
use App\Http\Controllers\AdmissionCommunicationModeController;
use App\Http\Controllers\AdmissionInformationSourceController;
use App\Http\Controllers\AdmissionNumberSchemeController;
use App\Http\Controllers\AdmissionSetupController;
use App\Http\Controllers\AdmissionCandidateController;
use App\Http\Controllers\AdmissionFormSaleController;


use App\Http\Controllers\StudentAdmissionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\StudentPromotionController;
use App\Http\Controllers\DirectStudentAdmissionController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentInformationDashboardController;

use App\Http\Controllers\FeeHeadController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\FeeInstallmentController;
use App\Http\Controllers\StudentFeeAssignmentController;
use App\Http\Controllers\FeeDashboardController;
use App\Http\Controllers\FeeCycleController;
use App\Http\Controllers\FeeComponentGroupController;
use App\Http\Controllers\MiscFeeComponentController;
use App\Http\Controllers\BankMasterController;
use App\Http\Controllers\SchoolAccountController;
use App\Http\Controllers\FeeReceiptSchemeController;
use App\Http\Controllers\LateFeeFineRuleController;
use App\Http\Controllers\ConcessionTypeController;
use App\Http\Controllers\PaymentModeController;
use App\Http\Controllers\ChequeBounceReasonController;
use App\Http\Controllers\FeeCompileController;
use App\Http\Controllers\FeeCompileQueueController;
use App\Http\Controllers\OptionalFeeAssignmentController;
use App\Http\Controllers\ConcessionAssignmentController;
use App\Http\Controllers\FeeWaiverAssignmentController;
use App\Http\Controllers\FineWaiverAssignmentController;
use App\Http\Controllers\CompositeConcessionController;
use App\Http\Controllers\FeeReceiptController;
use App\Http\Controllers\FeeRefundController;
use App\Http\Controllers\FeeChequeDdDetailController;
use App\Http\Controllers\TransportFeeController;

use App\Http\Controllers\TcReasonController;
use App\Http\Controllers\TcRemarkOptionController;
use App\Http\Controllers\TcLastResultOptionController;
use App\Http\Controllers\PromotionStatusController;
use App\Http\Controllers\StudentManagementController;
use App\Http\Controllers\StudentSuspensionController;
use App\Http\Controllers\StudentDeregistrationController;
use App\Http\Controllers\TransferCertificateController;
use App\Http\Controllers\ManualTransferCertificateController;
use App\Http\Controllers\TcRequestController;
use App\Http\Controllers\StudentProfileModifyRequestController;

use App\Http\Controllers\TeacherPortalController;
use App\Http\Controllers\TeacherAssignmentController;
use App\Http\Controllers\TeacherAttendanceController;
use App\Http\Controllers\TeacherAttendanceReportController;
use App\Http\Controllers\TeacherPeriodAttendanceController;
use App\Http\Controllers\TeacherStudentLeaveController;
use App\Http\Controllers\TeacherClassworkController;
use App\Http\Controllers\TeacherExaminationController;
use App\Http\Controllers\TeacherExaminationExtensionController;
use App\Http\Controllers\TeacherCommunicationController;
use App\Http\Controllers\TeacherLibraryController;
use App\Http\Controllers\TeacherStaffAttendanceController;
use App\Http\Controllers\TeacherPayrollExtensionController;
use App\Http\Controllers\TeacherPerformanceController;
use App\Http\Controllers\TeacherOperationsController;
use App\Http\Controllers\ModuleDashboardController;


use App\Http\Controllers\HrPayrollMasterController;
use App\Http\Controllers\HrPayrollProcessingController;
use App\Http\Controllers\HrAttendancePhase3Controller;


use App\Http\Controllers\EmployeeInformationController as EIC;

use App\Http\Controllers\StudentAppLoginController;

use App\Http\Controllers\UserActivityLogController;

/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return auth()->check()
        ? redirect()->route(\App\Support\ModuleLanding::resolve(auth()->user())[0])
        : redirect()->route('login');

});


Route::middleware(['auth'])->get('/all-modules', function () {
    return view('modules');
})->name('modules.index');

/*
|--------------------------------------------------------------------------
| GUEST ROUTES
|--------------------------------------------------------------------------
|
| Only users who are NOT logged in can access these.
|
*/

Route::middleware('guest')->group(function () {

    Route::get(
        '/login',
        [LoginController::class, 'showLoginForm']
    )->name('login');


    Route::post(
        '/login',
        [LoginController::class, 'login']
    )->name('login.submit');

});


/*
|--------------------------------------------------------------------------
| AUTHENTICATED SCHOOL ERP
|--------------------------------------------------------------------------
|
| EVERYTHING below requires login.
|
| IMPORTANT:
| auth runs BEFORE permission middleware.
|
*/

Route::middleware(['auth'])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | DASHBOARD / LOGOUT
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->middleware('role:Super Admin')->name('dashboard');


    Route::post(
        '/logout',
        [LoginController::class, 'logout']
    )->name('logout');



    /*
    |--------------------------------------------------------------------------
    | ACADEMIC YEAR
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'academic-years',
        AcademicYearController::class
    );



    /*
    |--------------------------------------------------------------------------
    | WINGS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/wings',
        [WingController::class, 'index']
    )
        ->middleware('permission:wing.view')
        ->name('wings.index');


    Route::get(
        '/wings/create',
        [WingController::class, 'create']
    )
        ->middleware('permission:wing.create')
        ->name('wings.create');


    Route::post(
        '/wings',
        [WingController::class, 'store']
    )
        ->middleware('permission:wing.create')
        ->name('wings.store');


    Route::get(
        '/wings/{wing}/edit',
        [WingController::class, 'edit']
    )
        ->middleware('permission:wing.edit')
        ->name('wings.edit');


    Route::put(
        '/wings/{wing}',
        [WingController::class, 'update']
    )
        ->middleware('permission:wing.edit')
        ->name('wings.update');


    Route::delete(
        '/wings/{wing}',
        [WingController::class, 'destroy']
    )
        ->middleware('permission:wing.delete')
        ->name('wings.destroy');



    /*
    |--------------------------------------------------------------------------
    | CLASSES
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/classes',
        [SchoolClassController::class, 'index']
    )
        ->middleware('permission:class.view')
        ->name('school-classes.index');


    Route::get(
        '/classes/create',
        [SchoolClassController::class, 'create']
    )
        ->middleware('permission:class.create')
        ->name('school-classes.create');


    Route::post(
        '/classes',
        [SchoolClassController::class, 'store']
    )
        ->middleware('permission:class.create')
        ->name('school-classes.store');


    Route::get(
        '/classes/{schoolClass}/edit',
        [SchoolClassController::class, 'edit']
    )
        ->middleware('permission:class.edit')
        ->name('school-classes.edit');

    Route::post('/classes/reorder', [SchoolClassController::class, 'reorder'])
        ->middleware('permission:class.edit')
        ->name('school-classes.reorder');    


    Route::put(
        '/classes/{schoolClass}',
        [SchoolClassController::class, 'update']
    )
        ->middleware('permission:class.edit')
        ->name('school-classes.update');


    Route::delete(
        '/classes/{schoolClass}',
        [SchoolClassController::class, 'destroy']
    )
        ->middleware('permission:class.delete')
        ->name('school-classes.destroy');



    /*
    |--------------------------------------------------------------------------
    | SECTIONS
    |--------------------------------------------------------------------------
    */

    Route::post('/sections/reorder', [SectionController::class, 'reorder'])
        ->middleware('permission:section.edit')
        ->name('sections.reorder');

    Route::get(
        '/sections',
        [SectionController::class, 'index']
    )
        ->middleware('permission:section.view')
        ->name('sections.index');


    Route::get(
        '/sections/create',
        [SectionController::class, 'create']
    )
        ->middleware('permission:section.create')
        ->name('sections.create');


    Route::post(
        '/sections',
        [SectionController::class, 'store']
    )
        ->middleware('permission:section.create')
        ->name('sections.store');


    Route::get(
        '/sections/{section}/edit',
        [SectionController::class, 'edit']
    )
        ->middleware('permission:section.edit')
        ->name('sections.edit');


    Route::put(
        '/sections/{section}',
        [SectionController::class, 'update']
    )
        ->middleware('permission:section.edit')
        ->name('sections.update');


    Route::delete(
        '/sections/{section}',
        [SectionController::class, 'destroy']
    )
        ->middleware('permission:section.delete')
        ->name('sections.destroy');



    /*
    |--------------------------------------------------------------------------
    | SUBJECTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/subjects',
        [SubjectController::class, 'index']
    )
        ->middleware('permission:subject.view')
        ->name('subjects.index');


    Route::get(
        '/subjects/create',
        [SubjectController::class, 'create']
    )
        ->middleware('permission:subject.create')
        ->name('subjects.create');


    Route::post(
        '/subjects',
        [SubjectController::class, 'store']
    )
        ->middleware('permission:subject.create')
        ->name('subjects.store');


    Route::get(
        '/subjects/{subject}/edit',
        [SubjectController::class, 'edit']
    )
        ->middleware('permission:subject.edit')
        ->name('subjects.edit');


    Route::put(
        '/subjects/{subject}',
        [SubjectController::class, 'update']
    )
        ->middleware('permission:subject.edit')
        ->name('subjects.update');


    Route::delete(
        '/subjects/{subject}',
        [SubjectController::class, 'destroy']
    )
        ->middleware('permission:subject.delete')
        ->name('subjects.destroy');



    /*
    |--------------------------------------------------------------------------
    | CLASS SUBJECT MAPPING
    |--------------------------------------------------------------------------
    */

    // Static route FIRST

    Route::get(
        '/class-subjects/mapped-subjects',
        [ClassSubjectController::class, 'mappedSubjects']
    )
        ->middleware('permission:class-subject.view')
        ->name('class-subjects.mapped-subjects');


    Route::get(
        '/class-subjects',
        [ClassSubjectController::class, 'index']
    )
        ->middleware('permission:class-subject.view')
        ->name('class-subjects.index');


    Route::get(
        '/class-subjects/create',
        [ClassSubjectController::class, 'create']
    )
        ->middleware('permission:class-subject.create')
        ->name('class-subjects.create');


    Route::post(
        '/class-subjects',
        [ClassSubjectController::class, 'store']
    )
        ->middleware('permission:class-subject.create')
        ->name('class-subjects.store');


    Route::delete(
        '/class-subjects/{classSubject}',
        [ClassSubjectController::class, 'destroy']
    )
        ->whereNumber('classSubject')
        ->middleware('permission:class-subject.delete')
        ->name('class-subjects.destroy');



    /*
    |--------------------------------------------------------------------------
    | SECTION GROUPS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/section-groups/sections',
        [SectionGroupController::class, 'getSections']
    )
        ->middleware('permission:section-group.view')
        ->name('section-groups.sections');


    Route::get(
        '/section-groups',
        [SectionGroupController::class, 'index']
    )
        ->middleware('permission:section-group.view')
        ->name('section-groups.index');


    Route::get(
        '/section-groups/create',
        [SectionGroupController::class, 'create']
    )
        ->middleware('permission:section-group.create')
        ->name('section-groups.create');


    Route::post(
        '/section-groups',
        [SectionGroupController::class, 'store']
    )
        ->middleware('permission:section-group.create')
        ->name('section-groups.store');


    Route::get(
        '/section-groups/{sectionGroup}/edit',
        [SectionGroupController::class, 'edit']
    )
        ->whereNumber('sectionGroup')
        ->middleware('permission:section-group.edit')
        ->name('section-groups.edit');


    Route::put(
        '/section-groups/{sectionGroup}',
        [SectionGroupController::class, 'update']
    )
        ->whereNumber('sectionGroup')
        ->middleware('permission:section-group.edit')
        ->name('section-groups.update');


    Route::delete(
        '/section-groups/{sectionGroup}',
        [SectionGroupController::class, 'destroy']
    )
        ->whereNumber('sectionGroup')
        ->middleware('permission:section-group.delete')
        ->name('section-groups.destroy');



    /*
    |--------------------------------------------------------------------------
    | CALENDAR EVENT TYPES
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/calendar-event-types',
        [CalendarEventTypeController::class, 'index']
    )
        ->middleware('permission:calendar.view')
        ->name('calendar-event-types.index');


    Route::get(
        '/calendar-event-types/create',
        [CalendarEventTypeController::class, 'create']
    )
        ->middleware('permission:calendar.create')
        ->name('calendar-event-types.create');


    Route::post(
        '/calendar-event-types',
        [CalendarEventTypeController::class, 'store']
    )
        ->middleware('permission:calendar.create')
        ->name('calendar-event-types.store');


    Route::get(
        '/calendar-event-types/{calendarEventType}/edit',
        [CalendarEventTypeController::class, 'edit']
    )
        ->whereNumber('calendarEventType')
        ->middleware('permission:calendar.edit')
        ->name('calendar-event-types.edit');


    Route::put(
        '/calendar-event-types/{calendarEventType}',
        [CalendarEventTypeController::class, 'update']
    )
        ->whereNumber('calendarEventType')
        ->middleware('permission:calendar.edit')
        ->name('calendar-event-types.update');


    Route::delete(
        '/calendar-event-types/{calendarEventType}',
        [CalendarEventTypeController::class, 'destroy']
    )
        ->whereNumber('calendarEventType')
        ->middleware('permission:calendar.delete')
        ->name('calendar-event-types.destroy');



    /*
    |--------------------------------------------------------------------------
    | SCHOOL CALENDAR
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/school-calendar',
        [SchoolCalendarController::class, 'index']
    )
        ->middleware('permission:calendar.view')
        ->name('school-calendar.index');


    Route::get(
        '/school-calendar/create',
        [SchoolCalendarController::class, 'create']
    )
        ->middleware('permission:calendar.create')
        ->name('school-calendar.create');


    Route::post(
        '/school-calendar',
        [SchoolCalendarController::class, 'store']
    )
        ->middleware('permission:calendar.create')
        ->name('school-calendar.store');


    Route::get(
        '/school-calendar/{schoolCalendarEvent}/edit',
        [SchoolCalendarController::class, 'edit']
    )
        ->whereNumber('schoolCalendarEvent')
        ->middleware('permission:calendar.edit')
        ->name('school-calendar.edit');


    Route::put(
        '/school-calendar/{schoolCalendarEvent}',
        [SchoolCalendarController::class, 'update']
    )
        ->whereNumber('schoolCalendarEvent')
        ->middleware('permission:calendar.edit')
        ->name('school-calendar.update');


    Route::delete(
        '/school-calendar/{schoolCalendarEvent}',
        [SchoolCalendarController::class, 'destroy']
    )
        ->whereNumber('schoolCalendarEvent')
        ->middleware('permission:calendar.delete')
        ->name('school-calendar.destroy');



    /*
    |--------------------------------------------------------------------------
    | ADMISSION SESSION
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admission-sessions',
        [AdmissionSessionController::class, 'index']
    )
        ->middleware('permission:admission-session.view')
        ->name('admission-sessions.index');


    Route::get(
        '/admission-sessions/create',
        [AdmissionSessionController::class, 'create']
    )
        ->middleware('permission:admission-session.create')
        ->name('admission-sessions.create');


    Route::post(
        '/admission-sessions',
        [AdmissionSessionController::class, 'store']
    )
        ->middleware('permission:admission-session.create')
        ->name('admission-sessions.store');


    Route::get(
        '/admission-sessions/{admissionSession}/edit',
        [AdmissionSessionController::class, 'edit']
    )
        ->whereNumber('admissionSession')
        ->middleware('permission:admission-session.edit')
        ->name('admission-sessions.edit');


    Route::put(
        '/admission-sessions/{admissionSession}',
        [AdmissionSessionController::class, 'update']
    )
        ->whereNumber('admissionSession')
        ->middleware('permission:admission-session.edit')
        ->name('admission-sessions.update');


    Route::delete(
        '/admission-sessions/{admissionSession}',
        [AdmissionSessionController::class, 'destroy']
    )
        ->whereNumber('admissionSession')
        ->middleware('permission:admission-session.delete')
        ->name('admission-sessions.destroy');



    /*
    |--------------------------------------------------------------------------
    | ADMISSION ENQUIRIES
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admission-enquiries',
        [AdmissionEnquiryController::class, 'index']
    )
        ->middleware('permission:admission-enquiry.view')
        ->name('admission-enquiries.index');


    Route::get(
        '/admission-enquiries/create',
        [AdmissionEnquiryController::class, 'create']
    )
        ->middleware('permission:admission-enquiry.create')
        ->name('admission-enquiries.create');


    Route::post(
        '/admission-enquiries',
        [AdmissionEnquiryController::class, 'store']
    )
        ->middleware('permission:admission-enquiry.create')
        ->name('admission-enquiries.store');


    Route::get(
        '/admission-enquiries/{admissionEnquiry}/edit',
        [AdmissionEnquiryController::class, 'edit']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-enquiry.edit')
        ->name('admission-enquiries.edit');


    Route::put(
        '/admission-enquiries/{admissionEnquiry}',
        [AdmissionEnquiryController::class, 'update']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-enquiry.edit')
        ->name('admission-enquiries.update');


    Route::delete(
        '/admission-enquiries/{admissionEnquiry}',
        [AdmissionEnquiryController::class, 'destroy']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-enquiry.delete')
        ->name('admission-enquiries.destroy');



    /*
    |--------------------------------------------------------------------------
    | ADMISSION FOLLOWUPS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admission-followups',
        [AdmissionFollowupController::class, 'index']
    )
        ->middleware('permission:admission-followup.view')
        ->name('admission-followups.index');


    Route::get(
        '/admission-enquiries/{admissionEnquiry}/followups/create',
        [AdmissionFollowupController::class, 'create']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-followup.create')
        ->name('admission-followups.create');


    Route::post(
        '/admission-enquiries/{admissionEnquiry}/followups',
        [AdmissionFollowupController::class, 'store']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-followup.create')
        ->name('admission-followups.store');


    Route::get(
        '/admission-followups/{admissionFollowup}/edit',
        [AdmissionFollowupController::class, 'edit']
    )
        ->whereNumber('admissionFollowup')
        ->middleware('permission:admission-followup.edit')
        ->name('admission-followups.edit');


    Route::put(
        '/admission-followups/{admissionFollowup}',
        [AdmissionFollowupController::class, 'update']
    )
        ->whereNumber('admissionFollowup')
        ->middleware('permission:admission-followup.edit')
        ->name('admission-followups.update');


    Route::delete(
        '/admission-followups/{admissionFollowup}',
        [AdmissionFollowupController::class, 'destroy']
    )
        ->whereNumber('admissionFollowup')
        ->middleware('permission:admission-followup.delete')
        ->name('admission-followups.destroy');



    /*
    |--------------------------------------------------------------------------
    | ADMISSION APPLICATIONS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/admission-applications',
        [AdmissionApplicationController::class, 'index']
    )
        ->middleware('permission:admission-application.view')
        ->name('admission-applications.index');


    Route::get(
        '/admission-enquiries/{admissionEnquiry}/application/create',
        [AdmissionApplicationController::class, 'create']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-application.create')
        ->name('admission-applications.create');


    Route::post(
        '/admission-enquiries/{admissionEnquiry}/application',
        [AdmissionApplicationController::class, 'store']
    )
        ->whereNumber('admissionEnquiry')
        ->middleware('permission:admission-application.create')
        ->name('admission-applications.store');


    Route::get(
        '/admission-applications/{admissionApplication}/edit',
        [AdmissionApplicationController::class, 'edit']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-application.edit')
        ->name('admission-applications.edit');


    Route::put(
        '/admission-applications/{admissionApplication}',
        [AdmissionApplicationController::class, 'update']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-application.edit')
        ->name('admission-applications.update');



    /*
    |--------------------------------------------------------------------------
    | ADMISSION DOCUMENTS
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/admission-applications/{admissionApplication}/documents',
        [AdmissionApplicationDocumentController::class, 'store']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-document.create')
        ->name('admission-documents.store');


    Route::put(
        '/admission-documents/{document}/verify',
        [AdmissionApplicationDocumentController::class, 'verify']
    )
        ->whereNumber('document')
        ->middleware('permission:admission-document.verify')
        ->name('admission-documents.verify');


    Route::delete(
        '/admission-documents/{document}',
        [AdmissionApplicationDocumentController::class, 'destroy']
    )
        ->whereNumber('document')
        ->middleware('permission:admission-document.delete')
        ->name('admission-documents.destroy');



    /*
    |--------------------------------------------------------------------------
    | APPLICATION REVIEW
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/admission-applications/{admissionApplication}/review',
        [AdmissionApplicationReviewController::class, 'review']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-application.review')
        ->name('admission-applications.review');


    Route::post(
        '/admission-applications/{admissionApplication}/approve',
        [AdmissionApplicationReviewController::class, 'approve']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-application.approve')
        ->name('admission-applications.approve');


    Route::post(
        '/admission-applications/{admissionApplication}/reject',
        [AdmissionApplicationReviewController::class, 'reject']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:admission-application.reject')
        ->name('admission-applications.reject');

    Route::get(
        '/admission/masters/boards',
        [AdmissionBoardController::class, 'index']
    )
        ->middleware('permission:admission-board.view')
        ->name('admission-boards.index');

    Route::get(
        '/admission/masters/boards/create',
        [AdmissionBoardController::class, 'create']
    )
        ->middleware('permission:admission-board.create')
        ->name('admission-boards.create');

    Route::post(
        '/admission/masters/boards',
        [AdmissionBoardController::class, 'store']
    )
        ->middleware('permission:admission-board.create')
        ->name('admission-boards.store');

    Route::get(
        '/admission/masters/boards/{admissionBoard}/edit',
        [AdmissionBoardController::class, 'edit']
    )
        ->middleware('permission:admission-board.edit')
        ->name('admission-boards.edit');

    Route::put(
        '/admission/masters/boards/{admissionBoard}',
        [AdmissionBoardController::class, 'update']
    )
        ->middleware('permission:admission-board.edit')
        ->name('admission-boards.update');

    Route::delete(
        '/admission/masters/boards/{admissionBoard}',
        [AdmissionBoardController::class, 'destroy']
    )
        ->middleware('permission:admission-board.delete')
        ->name('admission-boards.destroy');
        
    /*
    |--------------------------------------------------------------------------
    | APPLICATION -> STUDENT
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth')->get('/student-information/dashboard',
    [StudentInformationDashboardController::class, 'index'])
    ->name('student-information.dashboard');

    
    Route::get(
        '/admission-applications/{admissionApplication}/admit',
        [StudentAdmissionController::class, 'create']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:student-admission.create')
        ->name('student-admissions.create');


    Route::post(
        '/admission-applications/{admissionApplication}/admit',
        [StudentAdmissionController::class, 'store']
    )
        ->whereNumber('admissionApplication')
        ->middleware('permission:student-admission.create')
        ->name('student-admissions.store');



    /*
    |--------------------------------------------------------------------------
    | STUDENTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/students',
        [StudentController::class, 'index']
    )
        ->middleware('permission:student.view')
        ->name('students.index');

    require __DIR__.'/student_year_report.php';

    Route::get(
        '/student-management/get-sections',
        [StudentManagementController::class, 'getSections']
    )->name('student-management.get-sections');    

    /*
    |--------------------------------------------------------------------------
    | DIRECT STUDENT ADMISSION
    |--------------------------------------------------------------------------
    |
    | Static student routes MUST stay before /students/{student}
    |
    */

    Route::get(
        '/students/direct-admission/sections',
        [DirectStudentAdmissionController::class, 'getSections']
    )
        ->middleware('permission:student.create')
        ->name('students.direct-admission.sections');


    Route::get(
        '/students/create',
        [DirectStudentAdmissionController::class, 'create']
    )
        ->middleware('permission:student.create')
        ->name('students.create');


    Route::post(
        '/students',
        [DirectStudentAdmissionController::class, 'store']
    )
        ->middleware('permission:student.create')
        ->name('students.store');



    /*
    |--------------------------------------------------------------------------
    | STUDENT BULK IMPORT
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/students/import',
        [StudentImportController::class, 'index']
    )
        ->middleware('permission:student.create')
        ->name('students.import');


    Route::get(
        '/students/import/template',
        [StudentImportController::class, 'downloadTemplate']
    )
        ->middleware('permission:student.create')
        ->name('students.import.template');


    Route::post(
        '/students/import/preview',
        [StudentImportController::class, 'preview']
    )
        ->middleware('permission:student.create')
        ->name('students.import.preview');


    Route::post(
        '/students/import/confirm',
        [StudentImportController::class, 'confirm']
    )
        ->middleware('permission:student.create')
        ->name('students.import.confirm');



    /*
    |--------------------------------------------------------------------------
    | STUDENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/student-documents',
        [StudentDocumentController::class, 'index']
    )
        ->middleware('permission:student-document.view')
        ->name('student-documents.index');


    Route::get(
        '/student-documents/create',
        [StudentDocumentController::class, 'create']
    )
        ->middleware('permission:student-document.create')
        ->name('student-documents.create');


    Route::get(
        '/students/{student}/documents',
        [StudentDocumentController::class, 'studentDocuments']
    )
        ->whereNumber('student')
        ->middleware('permission:student-document.view')
        ->name('student-documents.student');


    Route::post(
        '/students/{student}/documents',
        [StudentDocumentController::class, 'store']
    )
        ->whereNumber('student')
        ->middleware('permission:student-document.create')
        ->name('student-documents.store');


    Route::get(
        '/student-documents/{studentDocument}/edit',
        [StudentDocumentController::class, 'edit']
    )
        ->whereNumber('studentDocument')
        ->middleware('permission:student-document.edit')
        ->name('student-documents.edit');


    Route::put(
        '/student-documents/{studentDocument}',
        [StudentDocumentController::class, 'update']
    )
        ->whereNumber('studentDocument')
        ->middleware('permission:student-document.edit')
        ->name('student-documents.update');


    Route::delete(
        '/student-documents/{studentDocument}',
        [StudentDocumentController::class, 'destroy']
    )
        ->whereNumber('studentDocument')
        ->middleware('permission:student-document.delete')
        ->name('student-documents.destroy');

    Route::get(
        '/student-documents/get-sections',
        [StudentDocumentController::class, 'getSections']
    )->name('student-documents.get-sections');

    /*
    |--------------------------------------------------------------------------
    | STUDENT ENROLLMENTS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/student-enrollments/sections',
        [StudentEnrollmentController::class, 'getSections']
    )
        ->middleware('permission:student-enrollment.view')
        ->name('student-enrollments.sections');


    Route::get(
        '/students/{student}/enrollments/create',
        [StudentEnrollmentController::class, 'create']
    )
        ->whereNumber('student')
        ->middleware('permission:student-enrollment.create')
        ->name('student-enrollments.create');


    Route::post(
        '/students/{student}/enrollments',
        [StudentEnrollmentController::class, 'store']
    )
        ->whereNumber('student')
        ->middleware('permission:student-enrollment.create')
        ->name('student-enrollments.store');


    Route::get(
        '/student-enrollments/{studentEnrollment}/edit',
        [StudentEnrollmentController::class, 'edit']
    )
        ->whereNumber('studentEnrollment')
        ->middleware('permission:student-enrollment.edit')
        ->name('student-enrollments.edit');


    Route::put(
        '/student-enrollments/{studentEnrollment}',
        [StudentEnrollmentController::class, 'update']
    )
        ->whereNumber('studentEnrollment')
        ->middleware('permission:student-enrollment.edit')
        ->name('student-enrollments.update');



    /*
    |--------------------------------------------------------------------------
    | Student Promotions / Repetitions
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/student-promotions',
        [StudentPromotionController::class, 'index']
    )->name('student-promotions.index');


    Route::get(
        '/student-promotions/get-sections',
        [StudentPromotionController::class, 'getSections']
    )->name('student-promotions.get-sections');


    Route::get(
        '/student-promotions/get-students',
        [StudentPromotionController::class, 'getStudents']
    )->name('student-promotions.get-students');


    Route::post(
        '/student-promotions',
        [StudentPromotionController::class, 'store']
    )->name('student-promotions.store');



    /*
    |--------------------------------------------------------------------------
    | INDIVIDUAL STUDENT
    |--------------------------------------------------------------------------
    |
    | Keep these AFTER static /students/... routes.
    |
    */

    Route::get(
        '/students/{student}',
        [StudentController::class, 'show']
    )
        ->whereNumber('student')
        ->middleware('permission:student.view')
        ->name('students.show');


    Route::get(
        '/students/{student}/edit',
        [StudentController::class, 'edit']
    )
        ->whereNumber('student')
        ->middleware('permission:student.edit')
        ->name('students.edit');


    Route::put(
        '/students/{student}',
        [StudentController::class, 'update']
    )
        ->whereNumber('student')
        ->middleware('permission:student.edit')
        ->name('students.update');

    Route::get(
        '/student-documents/sections',
        [StudentDocumentController::class, 'getSections']
    )
        ->middleware('permission:student-document.create')
        ->name('student-documents.sections');


    Route::get(
        '/student-documents/students',
        [StudentDocumentController::class, 'getStudents']
    )
        ->middleware('permission:student-document.create')
        ->name('student-documents.students');    

    Route::get(
        '/students/editable-list',
        [StudentController::class, 'editableList']
    )->name('students.editable-list');

    Route::put(
        '/students/editable-list/{student}',
        [StudentController::class, 'updateEditableList']
    )->name('students.editable-list.update');    

    /*
    |--------------------------------------------------------------------------
    | STUDENT ATTENDANCE
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/student-attendance',
        [StudentAttendanceController::class, 'create']
    )
        ->middleware('permission:student-attendance.create')
        ->name('student-attendance.create');


    Route::get(
        '/student-attendance/sections',
        [StudentAttendanceController::class, 'getSections']
    )
        ->middleware('permission:student-attendance.create')
        ->name('student-attendance.sections');


    Route::get(
        '/student-attendance/students',
        [StudentAttendanceController::class, 'getStudents']
    )
        ->middleware('permission:student-attendance.create')
        ->name('student-attendance.students');


    Route::post(
        '/student-attendance',
        [StudentAttendanceController::class, 'store']
    )
        ->middleware('permission:student-attendance.create')
        ->name('student-attendance.store');   

    Route::get(
        '/students/update-images',
        [StudentController::class, 'studentImages']
    )->name('students.images');

    Route::put(
        '/students/update-images/{student}',
        [StudentController::class, 'updateStudentImage']
    )->name('students.images.update');   
    
    Route::get(
        '/students/update-images',
        [StudentController::class, 'studentImages']
    )->name('students.images');


    Route::post(
        '/students/update-images/{student}',
        [StudentController::class, 'uploadStudentImages']
    )->name('students.images.upload');


    Route::delete(
        '/students/update-images/{student}/{imageType}',
        [StudentController::class, 'deleteStudentImage']
    )->name('students.images.delete');

    Route::get(
        '/student-management/assign-roll-no',
        [StudentManagementController::class, 'assignRollNo']
    )->name('student-management.assign-roll-no');

    Route::post(
        '/student-management/assign-roll-no',
        [StudentManagementController::class, 'updateRollNo']
    )->name('student-management.assign-roll-no.update');

    Route::get(
        '/student-management/section-change',
        [StudentManagementController::class, 'sectionChange']
    )->name('student-management.section-change');

    Route::post(
        '/student-management/section-change',
        [StudentManagementController::class, 'updateSection']
    )->name('student-management.section-change.update');

    Route::get(
        '/student-management/section-change-multiple',
        [StudentManagementController::class, 'sectionChangeMultiple']
    )->name('student-management.section-change-multiple');

    Route::post(
        '/student-management/section-change-multiple',
        [StudentManagementController::class, 'updateSectionMultiple']
    )->name('student-management.section-change-multiple.update');

    Route::get(
        '/student-management/class-change',
        [StudentManagementController::class, 'classChange']
    )->name('student-management.class-change');

    Route::post(
        '/student-management/class-change',
        [StudentManagementController::class, 'updateClass']
    )->name('student-management.class-change.update');

    Route::get(
        '/student-management/type-change',
        [StudentManagementController::class, 'typeChange']
    )->name('student-management.type-change');

    Route::post(
        '/student-management/type-change',
        [StudentManagementController::class, 'updateType']
    )->name('student-management.type-change.update');

    Route::get(
        '/student-management/suspension',
        [StudentSuspensionController::class, 'index']
    )->name('student-management.suspension');


    Route::post(
        '/student-management/suspension',
        [StudentSuspensionController::class, 'store']
    )->name('student-management.suspension.store');


    Route::post(
        '/student-management/suspension/{suspension}/revoke',
        [StudentSuspensionController::class, 'revoke']
    )->name('student-management.suspension.revoke');

    Route::get(
        '/student-management/de-registration',
        [StudentDeregistrationController::class, 'index']
    )->name('student-management.deregistration');


    Route::post(
        '/student-management/de-registration',
        [StudentDeregistrationController::class, 'store']
    )->name('student-management.deregistration.store');

    Route::get(
        '/student-management/transfer-certificate',
        [TransferCertificateController::class, 'index']
    )->name('student-management.transfer-certificate');


    Route::post(
        '/student-management/transfer-certificate',
        [TransferCertificateController::class, 'store']
    )->name('student-management.transfer-certificate.store');


    Route::post(
        '/student-management/transfer-certificate/{certificate}/issue',
        [TransferCertificateController::class, 'issue']
    )->name('student-management.transfer-certificate.issue');

    Route::post(
        '/student-management/transfer-certificate/{certificate}/cancel',
        [TransferCertificateController::class, 'cancel']
    )->name('student-management.transfer-certificate.cancel');

    Route::get(
        '/student-management/manual-transfer-certificate',
        [ManualTransferCertificateController::class, 'index']
    )->name('student-management.manual-transfer-certificate');


    Route::get(
        '/student-management/manual-transfer-certificate/create',
        [ManualTransferCertificateController::class, 'create']
    )->name('student-management.manual-transfer-certificate.create');


    Route::post(
        '/student-management/manual-transfer-certificate',
        [ManualTransferCertificateController::class, 'store']
    )->name('student-management.manual-transfer-certificate.store');


    Route::post(
        '/student-management/manual-transfer-certificate/{certificate}/issue',
        [ManualTransferCertificateController::class, 'issue']
    )->name('student-management.manual-transfer-certificate.issue');


    Route::post(
        '/student-management/manual-transfer-certificate/{certificate}/cancel',
        [ManualTransferCertificateController::class, 'cancel']
    )->name('student-management.manual-transfer-certificate.cancel');
        
    /*
    |--------------------------------------------------------------------------
    | FEE HEADS
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fee-heads',
        [FeeHeadController::class, 'index']
    )
        ->middleware('permission:fee-head.view')
        ->name('fee-heads.index');


    Route::get(
        '/fee-heads/create',
        [FeeHeadController::class, 'create']
    )
        ->middleware('permission:fee-head.create')
        ->name('fee-heads.create');


    Route::post(
        '/fee-heads',
        [FeeHeadController::class, 'store']
    )
        ->middleware('permission:fee-head.create')
        ->name('fee-heads.store');


    Route::get(
        '/fee-heads/{feeHead}/edit',
        [FeeHeadController::class, 'edit']
    )
        ->whereNumber('feeHead')
        ->middleware('permission:fee-head.edit')
        ->name('fee-heads.edit');


    Route::put(
        '/fee-heads/{feeHead}',
        [FeeHeadController::class, 'update']
    )
        ->whereNumber('feeHead')
        ->middleware('permission:fee-head.edit')
        ->name('fee-heads.update');


    Route::delete(
        '/fee-heads/{feeHead}',
        [FeeHeadController::class, 'destroy']
    )
        ->whereNumber('feeHead')
        ->middleware('permission:fee-head.delete')
        ->name('fee-heads.destroy');    

    Route::get(
        '/student-management/tc-requests',
        [TcRequestController::class, 'index']
    )->name('student-management.tc-requests');

    Route::post(
        '/student-management/tc-requests',
        [TcRequestController::class, 'store']
    )->name('student-management.tc-requests.store');

    Route::post(
        '/student-management/tc-requests/{tcRequest}/approve',
        [TcRequestController::class, 'approve']
    )->name('student-management.tc-requests.approve');

    Route::post(
        '/student-management/tc-requests/{tcRequest}/reject',
        [TcRequestController::class, 'reject']
    )->name('student-management.tc-requests.reject');    

    Route::get(
        '/student-management/profile-modify-requests',
        [StudentProfileModifyRequestController::class, 'index']
    )->name('student-management.profile-modify-requests');

    Route::post(
        '/student-management/profile-modify-requests',
        [StudentProfileModifyRequestController::class, 'store']
    )->name('student-management.profile-modify-requests.store');

    Route::post(
        '/student-management/profile-modify-requests/{modifyRequest}/approve',
        [StudentProfileModifyRequestController::class, 'approve']
    )->name('student-management.profile-modify-requests.approve');

    Route::post(
        '/student-management/profile-modify-requests/{modifyRequest}/reject',
        [StudentProfileModifyRequestController::class, 'reject']
    )->name('student-management.profile-modify-requests.reject');

    /*
    |--------------------------------------------------------------------------
    | FEE STRUCTURES
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fee-structures',
        [FeeStructureController::class, 'index']
    )
        ->middleware('permission:fee-structure.view')
        ->name('fee-structures.index');


    Route::get(
        '/fee-structures/create',
        [FeeStructureController::class, 'create']
    )
        ->middleware('permission:fee-structure.create')
        ->name('fee-structures.create');


    Route::post(
        '/fee-structures',
        [FeeStructureController::class, 'store']
    )
        ->middleware('permission:fee-structure.create')
        ->name('fee-structures.store');


    Route::get(
        '/fee-structures/{feeStructure}/edit',
        [FeeStructureController::class, 'edit']
    )
        ->whereNumber('feeStructure')
        ->middleware('permission:fee-structure.edit')
        ->name('fee-structures.edit');


    Route::put(
        '/fee-structures/{feeStructure}',
        [FeeStructureController::class, 'update']
    )
        ->whereNumber('feeStructure')
        ->middleware('permission:fee-structure.edit')
        ->name('fee-structures.update');


    Route::delete(
        '/fee-structures/{feeStructure}',
        [FeeStructureController::class, 'destroy']
    )
        ->whereNumber('feeStructure')
        ->middleware('permission:fee-structure.delete')
        ->name('fee-structures.destroy');    

    /*
    |--------------------------------------------------------------------------
    | FEE INSTALLMENTS / SCHEDULE
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fee-structures/{feeStructure}/installments',
        [FeeInstallmentController::class, 'index']
    )
        ->whereNumber('feeStructure')
        ->middleware('permission:fee-installment.view')
        ->name('fee-installments.index');


    Route::get(
        '/fee-structures/{feeStructure}/items/{feeStructureItem}/installments/create',
        [FeeInstallmentController::class, 'create']
    )
        ->whereNumber([
            'feeStructure',
            'feeStructureItem'
        ])
        ->middleware('permission:fee-installment.create')
        ->name('fee-installments.create');


    Route::post(
        '/fee-structures/{feeStructure}/items/{feeStructureItem}/installments',
        [FeeInstallmentController::class, 'store']
    )
        ->whereNumber([
            'feeStructure',
            'feeStructureItem'
        ])
        ->middleware('permission:fee-installment.create')
        ->name('fee-installments.store');


    Route::post(
        '/fee-structures/{feeStructure}/items/{feeStructureItem}/installments/generate',
        [FeeInstallmentController::class, 'generate']
    )
        ->whereNumber([
            'feeStructure',
            'feeStructureItem'
        ])
        ->middleware('permission:fee-installment.create')
        ->name('fee-installments.generate');


    Route::get(
        '/fee-installments/{feeInstallment}/edit',
        [FeeInstallmentController::class, 'edit']
    )
        ->whereNumber('feeInstallment')
        ->middleware('permission:fee-installment.edit')
        ->name('fee-installments.edit');


    Route::put(
        '/fee-installments/{feeInstallment}',
        [FeeInstallmentController::class, 'update']
    )
        ->whereNumber('feeInstallment')
        ->middleware('permission:fee-installment.edit')
        ->name('fee-installments.update');


    Route::delete(
        '/fee-installments/{feeInstallment}',
        [FeeInstallmentController::class, 'destroy']
    )
        ->whereNumber('feeInstallment')
        ->middleware('permission:fee-installment.delete')
        ->name('fee-installments.destroy');

    /*
    |--------------------------------------------------------------------------
    | Student Fee Assignment
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/student-fee-assignments',
        [StudentFeeAssignmentController::class, 'index']
    )
        ->middleware('permission:student-fee-assignment.view')
        ->name('student-fee-assignments.index');


    Route::get(
        '/student-fee-assignments/create',
        [StudentFeeAssignmentController::class, 'create']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.create');


    Route::get(
        '/student-fee-assignments/sections',
        [StudentFeeAssignmentController::class, 'getSections']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.sections');


    Route::get(
        '/student-fee-assignments/students',
        [StudentFeeAssignmentController::class, 'getStudents']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.students');


    Route::get(
        '/student-fee-assignments/fee-structures',
        [StudentFeeAssignmentController::class, 'getFeeStructures']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.fee-structures');


    Route::post(
        '/student-fee-assignments/preview',
        [StudentFeeAssignmentController::class, 'preview']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.preview');


    Route::post(
        '/student-fee-assignments',
        [StudentFeeAssignmentController::class, 'store']
    )
        ->middleware('permission:student-fee-assignment.create')
        ->name('student-fee-assignments.store');


    Route::get(
        '/student-fee-assignments/{studentFeeAssignment}',
        [StudentFeeAssignmentController::class, 'show']
    )
        ->whereNumber('studentFeeAssignment')
        ->middleware('permission:student-fee-assignment.view')
        ->name('student-fee-assignments.show');

    Route::get(
        '/student-fee-assignments/bulk',
        [StudentFeeAssignmentController::class, 'bulkCreate']
    )
        ->middleware('permission:student-fee-assignment.bulk-create')
        ->name('student-fee-assignments.bulk');


    Route::post(
        '/student-fee-assignments/bulk',
        [StudentFeeAssignmentController::class, 'bulkStore']
    )
        ->middleware('permission:student-fee-assignment.bulk-create')
        ->name('student-fee-assignments.bulk.store');    

    Route::get(
        '/fees',
        [FeeDashboardController::class, 'index']
    )
        ->middleware('permission:fee-head.view')
        ->name('fees.dashboard');    

    Route::get(
        '/fees/setup/cycles',
        [FeeCycleController::class, 'index']
    )
        ->middleware('permission:fee-cycle.view')
        ->name('fee-cycles.index');


    Route::get(
        '/fees/setup/cycles/create',
        [FeeCycleController::class, 'create']
    )
        ->middleware('permission:fee-cycle.create')
        ->name('fee-cycles.create');


    Route::post(
        '/fees/setup/cycles',
        [FeeCycleController::class, 'store']
    )
        ->middleware('permission:fee-cycle.create')
        ->name('fee-cycles.store');


    Route::get(
        '/fees/setup/cycles/{feeCycle}/edit',
        [FeeCycleController::class, 'edit']
    )
        ->whereNumber('feeCycle')
        ->middleware('permission:fee-cycle.edit')
        ->name('fee-cycles.edit');


    Route::put(
        '/fees/setup/cycles/{feeCycle}',
        [FeeCycleController::class, 'update']
    )
        ->whereNumber('feeCycle')
        ->middleware('permission:fee-cycle.edit')
        ->name('fee-cycles.update');


    Route::delete(
        '/fees/setup/cycles/{feeCycle}',
        [FeeCycleController::class, 'destroy']
    )
        ->whereNumber('feeCycle')
        ->middleware('permission:fee-cycle.delete')
        ->name('fee-cycles.destroy');   

    Route::post('/fees/setup/cycles/reorder', [FeeCycleController::class, 'reorder'])
    ->middleware('permission:fee-cycle.edit')
    ->name('fee-cycles.reorder');
     

    Route::get(
        '/fees/setup/component-groups',
        [FeeComponentGroupController::class, 'index']
    )
        ->middleware('permission:fee-component-group.view')
        ->name('fee-component-groups.index');


    Route::get(
        '/fees/setup/component-groups/create',
        [FeeComponentGroupController::class, 'create']
    )
        ->middleware('permission:fee-component-group.create')
        ->name('fee-component-groups.create');


    Route::post(
        '/fees/setup/component-groups',
        [FeeComponentGroupController::class, 'store']
    )
        ->middleware('permission:fee-component-group.create')
        ->name('fee-component-groups.store');


    Route::get(
        '/fees/setup/component-groups/{feeComponentGroup}/edit',
        [FeeComponentGroupController::class, 'edit']
    )
        ->whereNumber('feeComponentGroup')
        ->middleware('permission:fee-component-group.edit')
        ->name('fee-component-groups.edit');


    Route::put(
        '/fees/setup/component-groups/{feeComponentGroup}',
        [FeeComponentGroupController::class, 'update']
    )
        ->whereNumber('feeComponentGroup')
        ->middleware('permission:fee-component-group.edit')
        ->name('fee-component-groups.update');


    Route::delete(
        '/fees/setup/component-groups/{feeComponentGroup}',
        [FeeComponentGroupController::class, 'destroy']
    )
        ->whereNumber('feeComponentGroup')
        ->middleware('permission:fee-component-group.delete')
        ->name('fee-component-groups.destroy');    

    Route::get(
        '/fees/setup/misc-components',
        [MiscFeeComponentController::class, 'index']
    )
        ->middleware(
            'permission:misc-fee-component.view'
        )
        ->name('misc-fee-components.index');


    Route::get(
        '/fees/setup/misc-components/create',
        [MiscFeeComponentController::class, 'create']
    )
        ->middleware(
            'permission:misc-fee-component.create'
        )
        ->name('misc-fee-components.create');


    Route::post(
        '/fees/setup/misc-components',
        [MiscFeeComponentController::class, 'store']
    )
        ->middleware(
            'permission:misc-fee-component.create'
        )
        ->name('misc-fee-components.store');


    Route::get(
        '/fees/setup/misc-components/{miscFeeComponent}/edit',
        [MiscFeeComponentController::class, 'edit']
    )
        ->whereNumber('miscFeeComponent')
        ->middleware(
            'permission:misc-fee-component.edit'
        )
        ->name('misc-fee-components.edit');


    Route::put(
        '/fees/setup/misc-components/{miscFeeComponent}',
        [MiscFeeComponentController::class, 'update']
    )
        ->whereNumber('miscFeeComponent')
        ->middleware(
            'permission:misc-fee-component.edit'
        )
        ->name('misc-fee-components.update');


    Route::delete(
        '/fees/setup/misc-components/{miscFeeComponent}',
        [MiscFeeComponentController::class, 'destroy']
    )
        ->whereNumber('miscFeeComponent')
        ->middleware(
            'permission:misc-fee-component.delete'
        )
        ->name('misc-fee-components.destroy');    

    Route::get(
        '/fees/setup/banks',
        [BankMasterController::class, 'index']
    )
        ->middleware('permission:bank-master.view')
        ->name('bank-masters.index');


    Route::get(
        '/fees/setup/banks/create',
        [BankMasterController::class, 'create']
    )
        ->middleware('permission:bank-master.create')
        ->name('bank-masters.create');


    Route::post(
        '/fees/setup/banks',
        [BankMasterController::class, 'store']
    )
        ->middleware('permission:bank-master.create')
        ->name('bank-masters.store');


    Route::get(
        '/fees/setup/banks/{bankMaster}/edit',
        [BankMasterController::class, 'edit']
    )
        ->whereNumber('bankMaster')
        ->middleware('permission:bank-master.edit')
        ->name('bank-masters.edit');


    Route::put(
        '/fees/setup/banks/{bankMaster}',
        [BankMasterController::class, 'update']
    )
        ->whereNumber('bankMaster')
        ->middleware('permission:bank-master.edit')
        ->name('bank-masters.update');


    Route::delete(
        '/fees/setup/banks/{bankMaster}',
        [BankMasterController::class, 'destroy']
    )
        ->whereNumber('bankMaster')
        ->middleware('permission:bank-master.delete')
        ->name('bank-masters.destroy'); 
        
    Route::get(
        '/fees/setup/school-accounts',
        [SchoolAccountController::class, 'index']
    )
        ->middleware('permission:school-account.view')
        ->name('school-accounts.index');


    Route::get(
        '/fees/setup/school-accounts/create',
        [SchoolAccountController::class, 'create']
    )
        ->middleware('permission:school-account.create')
        ->name('school-accounts.create');


    Route::post(
        '/fees/setup/school-accounts',
        [SchoolAccountController::class, 'store']
    )
        ->middleware('permission:school-account.create')
        ->name('school-accounts.store');


    Route::get(
        '/fees/setup/school-accounts/{schoolAccount}/edit',
        [SchoolAccountController::class, 'edit']
    )
        ->whereNumber('schoolAccount')
        ->middleware('permission:school-account.edit')
        ->name('school-accounts.edit');


    Route::put(
        '/fees/setup/school-accounts/{schoolAccount}',
        [SchoolAccountController::class, 'update']
    )
        ->whereNumber('schoolAccount')
        ->middleware('permission:school-account.edit')
        ->name('school-accounts.update');


    Route::delete(
        '/fees/setup/school-accounts/{schoolAccount}',
        [SchoolAccountController::class, 'destroy']
    )
        ->whereNumber('schoolAccount')
        ->middleware('permission:school-account.delete')
        ->name('school-accounts.destroy');    

    Route::get(
        '/fees/setup/receipt-schemes',
        [FeeReceiptSchemeController::class, 'index']
    )
        ->middleware('permission:fee-receipt-scheme.view')
        ->name('fee-receipt-schemes.index');


    Route::get(
        '/fees/setup/receipt-schemes/create',
        [FeeReceiptSchemeController::class, 'create']
    )
        ->middleware('permission:fee-receipt-scheme.create')
        ->name('fee-receipt-schemes.create');


    Route::post(
        '/fees/setup/receipt-schemes',
        [FeeReceiptSchemeController::class, 'store']
    )
        ->middleware('permission:fee-receipt-scheme.create')
        ->name('fee-receipt-schemes.store');


    Route::get(
        '/fees/setup/receipt-schemes/{feeReceiptScheme}/edit',
        [FeeReceiptSchemeController::class, 'edit']
    )
        ->whereNumber('feeReceiptScheme')
        ->middleware('permission:fee-receipt-scheme.edit')
        ->name('fee-receipt-schemes.edit');


    Route::put(
        '/fees/setup/receipt-schemes/{feeReceiptScheme}',
        [FeeReceiptSchemeController::class, 'update']
    )
        ->whereNumber('feeReceiptScheme')
        ->middleware('permission:fee-receipt-scheme.edit')
        ->name('fee-receipt-schemes.update');


    Route::delete(
        '/fees/setup/receipt-schemes/{feeReceiptScheme}',
        [FeeReceiptSchemeController::class, 'destroy']
    )
        ->whereNumber('feeReceiptScheme')
        ->middleware('permission:fee-receipt-scheme.delete')
        ->name('fee-receipt-schemes.destroy');

    Route::get(
        '/fees/setup/late-fee-fines',
        [LateFeeFineRuleController::class, 'index']
    )
        ->middleware('permission:late-fee-fine.view')
        ->name('late-fee-fines.index');


    Route::get(
        '/fees/setup/late-fee-fines/create',
        [LateFeeFineRuleController::class, 'create']
    )
        ->middleware('permission:late-fee-fine.create')
        ->name('late-fee-fines.create');


    Route::post(
        '/fees/setup/late-fee-fines',
        [LateFeeFineRuleController::class, 'store']
    )
        ->middleware('permission:late-fee-fine.create')
        ->name('late-fee-fines.store');


    Route::get(
        '/fees/setup/late-fee-fines/{lateFeeFine}/edit',
        [LateFeeFineRuleController::class, 'edit']
    )
        ->whereNumber('lateFeeFine')
        ->middleware('permission:late-fee-fine.edit')
        ->name('late-fee-fines.edit');


    Route::put(
        '/fees/setup/late-fee-fines/{lateFeeFine}',
        [LateFeeFineRuleController::class, 'update']
    )
        ->whereNumber('lateFeeFine')
        ->middleware('permission:late-fee-fine.edit')
        ->name('late-fee-fines.update');


    Route::delete(
        '/fees/setup/late-fee-fines/{lateFeeFine}',
        [LateFeeFineRuleController::class, 'destroy']
    )
        ->whereNumber('lateFeeFine')
        ->middleware('permission:late-fee-fine.delete')
        ->name('late-fee-fines.destroy');
        
    Route::get(
        '/fees/setup/concession-types',
        [ConcessionTypeController::class, 'index']
    )
        ->middleware(
            'permission:concession-type.view'
        )
        ->name('concession-types.index');


    Route::get(
        '/fees/setup/concession-types/create',
        [ConcessionTypeController::class, 'create']
    )
        ->middleware(
            'permission:concession-type.create'
        )
        ->name('concession-types.create');


    Route::post(
        '/fees/setup/concession-types',
        [ConcessionTypeController::class, 'store']
    )
        ->middleware(
            'permission:concession-type.create'
        )
        ->name('concession-types.store');


    Route::get(
        '/fees/setup/concession-types/{concessionType}/edit',
        [ConcessionTypeController::class, 'edit']
    )
        ->whereNumber('concessionType')
        ->middleware(
            'permission:concession-type.edit'
        )
        ->name('concession-types.edit');


    Route::put(
        '/fees/setup/concession-types/{concessionType}',
        [ConcessionTypeController::class, 'update']
    )
        ->whereNumber('concessionType')
        ->middleware(
            'permission:concession-type.edit'
        )
        ->name('concession-types.update');


    Route::delete(
        '/fees/setup/concession-types/{concessionType}',
        [ConcessionTypeController::class, 'destroy']
    )
        ->whereNumber('concessionType')
        ->middleware(
            'permission:concession-type.delete'
        )
        ->name('concession-types.destroy');

    Route::get(
        '/fees/setup/payment-modes',
        [PaymentModeController::class, 'index']
    )
        ->middleware('permission:payment-mode.view')
        ->name('payment-modes.index');


    Route::get(
        '/fees/setup/payment-modes/create',
        [PaymentModeController::class, 'create']
    )
        ->middleware('permission:payment-mode.create')
        ->name('payment-modes.create');


    Route::post(
        '/fees/setup/payment-modes',
        [PaymentModeController::class, 'store']
    )
        ->middleware('permission:payment-mode.create')
        ->name('payment-modes.store');


    Route::get(
        '/fees/setup/payment-modes/{paymentMode}/edit',
        [PaymentModeController::class, 'edit']
    )
        ->whereNumber('paymentMode')
        ->middleware('permission:payment-mode.edit')
        ->name('payment-modes.edit');


    Route::put(
        '/fees/setup/payment-modes/{paymentMode}',
        [PaymentModeController::class, 'update']
    )
        ->whereNumber('paymentMode')
        ->middleware('permission:payment-mode.edit')
        ->name('payment-modes.update');


    Route::delete(
        '/fees/setup/payment-modes/{paymentMode}',
        [PaymentModeController::class, 'destroy']
    )
        ->whereNumber('paymentMode')
        ->middleware('permission:payment-mode.delete')
        ->name('payment-modes.destroy');    

    Route::get(
        '/fees/setup/cheque-bounce-reasons',
        [ChequeBounceReasonController::class, 'index']
    )
        ->middleware(
            'permission:cheque-bounce-reason.view'
        )
        ->name(
            'cheque-bounce-reasons.index'
        );


    Route::get(
        '/fees/setup/cheque-bounce-reasons/create',
        [ChequeBounceReasonController::class, 'create']
    )
        ->middleware(
            'permission:cheque-bounce-reason.create'
        )
        ->name(
            'cheque-bounce-reasons.create'
        );


    Route::post(
        '/fees/setup/cheque-bounce-reasons',
        [ChequeBounceReasonController::class, 'store']
    )
        ->middleware(
            'permission:cheque-bounce-reason.create'
        )
        ->name(
            'cheque-bounce-reasons.store'
        );


    Route::get(
        '/fees/setup/cheque-bounce-reasons/{chequeBounceReason}/edit',
        [ChequeBounceReasonController::class, 'edit']
    )
        ->whereNumber('chequeBounceReason')
        ->middleware(
            'permission:cheque-bounce-reason.edit'
        )
        ->name(
            'cheque-bounce-reasons.edit'
        );


    Route::put(
        '/fees/setup/cheque-bounce-reasons/{chequeBounceReason}',
        [ChequeBounceReasonController::class, 'update']
    )
        ->whereNumber('chequeBounceReason')
        ->middleware(
            'permission:cheque-bounce-reason.edit'
        )
        ->name(
            'cheque-bounce-reasons.update'
        );


    Route::delete(
        '/fees/setup/cheque-bounce-reasons/{chequeBounceReason}',
        [ChequeBounceReasonController::class, 'destroy']
    )
        ->whereNumber('chequeBounceReason')
        ->middleware(
            'permission:cheque-bounce-reason.delete'
        )
        ->name(
            'cheque-bounce-reasons.destroy'
        );    

    Route::get(
        '/fees/compile',
        [FeeCompileController::class, 'index']
    )
    ->middleware(
        'permission:student-fee-assignment.bulk-create'
    )
    ->name('fee-compile.index');


    Route::get(
        '/fees/compile/sections',
        [FeeCompileController::class, 'sections']
    )
    ->middleware(
        'permission:student-fee-assignment.bulk-create'
    )
    ->name('fee-compile.sections');


    Route::get(
        '/fees/compile/templates',
        [FeeCompileController::class, 'templates']
    )
    ->middleware(
        'permission:student-fee-assignment.bulk-create'
    )
    ->name('fee-compile.templates');


    Route::post(
        '/fees/compile/preview',
        [FeeCompileController::class, 'preview']
    )
    ->middleware(
        'permission:student-fee-assignment.bulk-create'
    )
    ->name('fee-compile.preview');


    Route::post(
        '/fees/compile/process',
        [FeeCompileController::class, 'compile']
    )
    ->middleware(
        'permission:student-fee-assignment.bulk-create'
    )
    ->name('fee-compile.process');    
    
    
    Route::get(
        '/fees/compile-queues',
        [FeeCompileQueueController::class, 'index']
    )
    ->middleware(
        'permission:fee-compile-queue.view'
    )
    ->name(
        'fee-compile-queues.index'
    );


    Route::get(
        '/fees/compile-queues/{feeCompileQueue}',
        [FeeCompileQueueController::class, 'show']
    )
    ->whereNumber('feeCompileQueue')
    ->middleware(
        'permission:fee-compile-queue.view'
    )
    ->name(
        'fee-compile-queues.show'
    );


    Route::post(
        '/fees/compile-queues/{feeCompileQueue}/cancel',
        [FeeCompileQueueController::class, 'cancel']
    )
    ->whereNumber('feeCompileQueue')
    ->middleware(
        'permission:fee-compile-queue.cancel'
    )
    ->name(
        'fee-compile-queues.cancel'
    );


    Route::post(
        '/fees/compile-queues/{feeCompileQueue}/retry',
        [FeeCompileQueueController::class, 'retry']
    )
    ->whereNumber('feeCompileQueue')
    ->middleware(
        'permission:fee-compile-queue.retry'
    )
    ->name(
        'fee-compile-queues.retry'
    );

    Route::get(
        '/fees/optional-assignments',
        [OptionalFeeAssignmentController::class, 'index']
    )
    ->middleware(
        'permission:optional-fee-assignment.view'
    )
    ->name(
        'optional-fee-assignments.index'
    );


    Route::get(
        '/fees/optional-assignments/create',
        [OptionalFeeAssignmentController::class, 'create']
    )
    ->middleware(
        'permission:optional-fee-assignment.create'
    )
    ->name(
        'optional-fee-assignments.create'
    );


    Route::get(
        '/fees/optional-assignments/students',
        [OptionalFeeAssignmentController::class, 'students']
    )
    ->middleware(
        'permission:optional-fee-assignment.create'
    )
    ->name(
        'optional-fee-assignments.students'
    );


    Route::post(
        '/fees/optional-assignments',
        [OptionalFeeAssignmentController::class, 'store']
    )
    ->middleware(
        'permission:optional-fee-assignment.create'
    )
    ->name(
        'optional-fee-assignments.store'
    );


    Route::delete(
        '/fees/optional-assignments/{optionalFeeAssignment}',
        [OptionalFeeAssignmentController::class, 'destroy']
    )
    ->whereNumber('optionalFeeAssignment')
    ->middleware(
        'permission:optional-fee-assignment.delete'
    )
    ->name(
        'optional-fee-assignments.destroy'
    );

    // =====================================================
    // CONCESSION ASSIGNMENTS
    // =====================================================

    Route::get(
        '/fees/concession-assignments',
        [ConcessionAssignmentController::class, 'index']
    )
    ->middleware(['auth', 'permission:concession-assignment.view'])
    ->name('concession-assignments.index');


    Route::get(
        '/fees/concession-assignments/create',
        [ConcessionAssignmentController::class, 'create']
    )
    ->middleware(['auth', 'permission:concession-assignment.create'])
    ->name('concession-assignments.create');


    Route::post(
        '/fees/concession-assignments',
        [ConcessionAssignmentController::class, 'store']
    )
    ->middleware(['auth', 'permission:concession-assignment.create'])
    ->name('concession-assignments.store');


    // AJAX - Student Search
    Route::get(
        '/fees/concession-assignments/students',
        [ConcessionAssignmentController::class, 'students']
    )
    ->middleware(['auth', 'permission:concession-assignment.create'])
    ->name('concession-assignments.students');


    // AJAX - Student Fee Dues
    Route::get(
        '/fees/concession-assignments/dues',
        [ConcessionAssignmentController::class, 'dues']
    )
    ->middleware(['auth', 'permission:concession-assignment.create'])
    ->name('concession-assignments.dues');


    // Approve
    Route::post(
        '/fees/concession-assignments/{concessionAssignment}/approve',
        [ConcessionAssignmentController::class, 'approve']
    )
    ->middleware(['auth', 'permission:concession-assignment.approve'])
    ->name('concession-assignments.approve');


    // Reject
    Route::post(
        '/fees/concession-assignments/{concessionAssignment}/reject',
        [ConcessionAssignmentController::class, 'reject']
    )
    ->middleware(['auth', 'permission:concession-assignment.approve'])
    ->name('concession-assignments.reject');


    // Delete / Reverse
    Route::delete(
        '/fees/concession-assignments/{concessionAssignment}',
        [ConcessionAssignmentController::class, 'destroy']
    )
    ->middleware(['auth', 'permission:concession-assignment.delete'])
    ->name('concession-assignments.destroy');

    // =====================================================
    // FEE WAIVER ASSIGNMENTS
    // =====================================================

    Route::get(
        '/fees/waiver-assignments',
        [FeeWaiverAssignmentController::class, 'index']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.view'
    ])
    ->name('fee-waiver-assignments.index');


    Route::get(
        '/fees/waiver-assignments/create',
        [FeeWaiverAssignmentController::class, 'create']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.create'
    ])
    ->name('fee-waiver-assignments.create');


    Route::get(
        '/fees/waiver-assignments/students',
        [FeeWaiverAssignmentController::class, 'students']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.create'
    ])
    ->name('fee-waiver-assignments.students');


    Route::get(
        '/fees/waiver-assignments/dues',
        [FeeWaiverAssignmentController::class, 'dues']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.create'
    ])
    ->name('fee-waiver-assignments.dues');


    Route::post(
        '/fees/waiver-assignments',
        [FeeWaiverAssignmentController::class, 'store']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.create'
    ])
    ->name('fee-waiver-assignments.store');


    Route::post(
        '/fees/waiver-assignments/{feeWaiverAssignment}/approve',
        [FeeWaiverAssignmentController::class, 'approve']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.approve'
    ])
    ->name('fee-waiver-assignments.approve');


    Route::post(
        '/fees/waiver-assignments/{feeWaiverAssignment}/reject',
        [FeeWaiverAssignmentController::class, 'reject']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.approve'
    ])
    ->name('fee-waiver-assignments.reject');


    Route::delete(
        '/fees/waiver-assignments/{feeWaiverAssignment}',
        [FeeWaiverAssignmentController::class, 'destroy']
    )
    ->middleware([
        'auth',
        'permission:fee-waiver-assignment.delete'
    ])
    ->name('fee-waiver-assignments.destroy');

    // =====================================================
    // FINE WAIVER ASSIGNMENTS
    // =====================================================

    Route::get(
        '/fees/fine-waiver-assignments',
        [FineWaiverAssignmentController::class, 'index']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.view'
    ])
    ->name('fine-waiver-assignments.index');


    Route::get(
        '/fees/fine-waiver-assignments/create',
        [FineWaiverAssignmentController::class, 'create']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.create'
    ])
    ->name('fine-waiver-assignments.create');


    Route::get(
        '/fees/fine-waiver-assignments/students',
        [FineWaiverAssignmentController::class, 'students']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.create'
    ])
    ->name('fine-waiver-assignments.students');


    Route::get(
        '/fees/fine-waiver-assignments/dues',
        [FineWaiverAssignmentController::class, 'dues']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.create'
    ])
    ->name('fine-waiver-assignments.dues');


    Route::post(
        '/fees/fine-waiver-assignments',
        [FineWaiverAssignmentController::class, 'store']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.create'
    ])
    ->name('fine-waiver-assignments.store');


    Route::post(
        '/fees/fine-waiver-assignments/{fineWaiverAssignment}/approve',
        [FineWaiverAssignmentController::class, 'approve']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.approve'
    ])
    ->name('fine-waiver-assignments.approve');


    Route::post(
        '/fees/fine-waiver-assignments/{fineWaiverAssignment}/reject',
        [FineWaiverAssignmentController::class, 'reject']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.approve'
    ])
    ->name('fine-waiver-assignments.reject');


    Route::delete(
        '/fees/fine-waiver-assignments/{fineWaiverAssignment}',
        [FineWaiverAssignmentController::class, 'destroy']
    )
    ->middleware([
        'auth',
        'permission:fine-waiver-assignment.delete'
    ])
    ->name('fine-waiver-assignments.destroy');

    /*
    |--------------------------------------------------------------------------
    | Composite Concession
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/composite-concessions',
        [CompositeConcessionController::class, 'index']
    )
    ->middleware('permission:composite-concession.view')
    ->name('composite-concessions.index');


    Route::get(
        '/fees/composite-concessions/create',
        [CompositeConcessionController::class, 'create']
    )
    ->middleware('permission:composite-concession.create')
    ->name('composite-concessions.create');


    /*
    |--------------------------------------------------------------------------
    | AJAX
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/composite-concessions/students',
        [CompositeConcessionController::class, 'students']
    )
    ->middleware('permission:composite-concession.create')
    ->name('composite-concessions.students');


    Route::get(
        '/fees/composite-concessions/dues',
        [CompositeConcessionController::class, 'dues']
    )
    ->middleware('permission:composite-concession.create')
    ->name('composite-concessions.dues');


    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/composite-concessions',
        [CompositeConcessionController::class, 'store']
    )
    ->middleware('permission:composite-concession.create')
    ->name('composite-concessions.store');


    /*
    |--------------------------------------------------------------------------
    | Approval
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/composite-concessions/{compositeConcession}/approve',
        [CompositeConcessionController::class, 'approve']
    )
    ->middleware('permission:composite-concession.approve')
    ->name('composite-concessions.approve');


    Route::post(
        '/fees/composite-concessions/{compositeConcession}/reject',
        [CompositeConcessionController::class, 'reject']
    )
    ->middleware('permission:composite-concession.approve')
    ->name('composite-concessions.reject');


    /*
    |--------------------------------------------------------------------------
    | Delete / Reverse
    |--------------------------------------------------------------------------
    */

    Route::delete(
        '/fees/composite-concessions/{compositeConcession}',
        [CompositeConcessionController::class, 'destroy']
    )
    ->middleware('permission:composite-concession.delete')
    ->name('composite-concessions.destroy');

    Route::get(
        '/fees/receipts',
        [FeeReceiptController::class, 'index']
    )
    ->middleware('permission:fee-collection.view')
    ->name('fee-receipts.index');


    Route::get(
        '/fees/receipts/create',
        [FeeReceiptController::class, 'create']
    )
    ->middleware('permission:fee-collection.create')
    ->name('fee-receipts.create');


    Route::get(
        '/fees/receipts/students',
        [FeeReceiptController::class, 'students']
    )
    ->middleware('permission:fee-collection.create')
    ->name('fee-receipts.students');


    Route::get(
        '/fees/receipts/dues',
        [FeeReceiptController::class, 'dues']
    )
    ->middleware('permission:fee-collection.create')
    ->name('fee-receipts.dues');


    Route::post(
        '/fees/receipts',
        [FeeReceiptController::class, 'store']
    )
    ->middleware('permission:fee-collection.create')
    ->name('fee-receipts.store');


    Route::get(
        '/fees/receipts/{feeReceipt}',
        [FeeReceiptController::class, 'show']
    )
    ->middleware('permission:fee-collection.view')
    ->name('fee-receipts.show');


    Route::get(
        '/fees/receipts/{feeReceipt}/print',
        [FeeReceiptController::class, 'print']
    )
    ->middleware('permission:fee-collection.receipt')
    ->name('fee-receipts.print');


    Route::post(
        '/fees/receipts/{feeReceipt}/cancel',
        [FeeReceiptController::class, 'cancel']
    )
    ->middleware('permission:fee-collection.cancel')
    ->name('fee-receipts.cancel');


    /*
    |--------------------------------------------------------------------------
    | Fee Refund
    |--------------------------------------------------------------------------
    */

    Route::get('/fees/refunds', [FeeRefundController::class, 'index'])
        ->middleware('permission:fee-refund.view')
        ->name('fee-refunds.index');

    Route::get('/fees/refunds/create', [FeeRefundController::class, 'create'])
        ->middleware('permission:fee-refund.create')
        ->name('fee-refunds.create');

    /*
    |--------------------------------------------------------------------------
    | AJAX
    |--------------------------------------------------------------------------
    */

    Route::get('/fees/refunds/students', [FeeRefundController::class, 'students'])
        ->middleware('permission:fee-refund.create')
        ->name('fee-refunds.students');

    Route::get('/fees/refunds/receipts', [FeeRefundController::class, 'receipts'])
        ->middleware('permission:fee-refund.create')
        ->name('fee-refunds.receipts');

    Route::get('/fees/refunds/items', [FeeRefundController::class, 'items'])
        ->middleware('permission:fee-refund.create')
        ->name('fee-refunds.items');

    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    Route::post('/fees/refunds', [FeeRefundController::class, 'store'])
        ->middleware('permission:fee-refund.create')
        ->name('fee-refunds.store');

    /*
    |--------------------------------------------------------------------------
    | View / Print / Cancel
    |--------------------------------------------------------------------------
    */

    Route::get('/fees/refunds/{feeRefund}', [FeeRefundController::class, 'show'])
        ->middleware('permission:fee-refund.view')
        ->name('fee-refunds.show');

    Route::get('/fees/refunds/{feeRefund}/print', [FeeRefundController::class, 'print'])
        ->middleware('permission:fee-refund.receipt')
        ->name('fee-refunds.print');

    Route::post('/fees/refunds/{feeRefund}/cancel', [FeeRefundController::class, 'cancel'])
        ->middleware('permission:fee-refund.cancel')
        ->name('fee-refunds.cancel');

    /*
    |--------------------------------------------------------------------------
    | Fee Collection - Cheque / DD Details
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/cheque-dd-details',
        [FeeChequeDdDetailController::class, 'index']
    )
    ->middleware(['auth', 'permission:cheque-dd.view'])
    ->name('cheque-dd-details.index');


    Route::get(
        '/fees/cheque-dd-details/create',
        [FeeChequeDdDetailController::class, 'create']
    )
    ->middleware(['auth', 'permission:cheque-dd.create'])
    ->name('cheque-dd-details.create');


    /*
    |--------------------------------------------------------------------------
    | AJAX - Receipt Details
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/cheque-dd-details/receipt-details',
        [FeeChequeDdDetailController::class, 'receiptDetails']
    )
    ->middleware(['auth', 'permission:cheque-dd.create'])
    ->name('cheque-dd-details.receipt-details');


    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/cheque-dd-details',
        [FeeChequeDdDetailController::class, 'store']
    )
    ->middleware(['auth', 'permission:cheque-dd.create'])
    ->name('cheque-dd-details.store');


    /*
    |--------------------------------------------------------------------------
    | Show
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/cheque-dd-details/{chequeDdDetail}',
        [FeeChequeDdDetailController::class, 'show']
    )
    ->middleware(['auth', 'permission:cheque-dd.view'])
    ->name('cheque-dd-details.show');


    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/fees/cheque-dd-details/{chequeDdDetail}/edit',
        [FeeChequeDdDetailController::class, 'edit']
    )
    ->middleware(['auth', 'permission:cheque-dd.edit'])
    ->name('cheque-dd-details.edit');


    Route::put(
        '/fees/cheque-dd-details/{chequeDdDetail}',
        [FeeChequeDdDetailController::class, 'update']
    )
    ->middleware(['auth', 'permission:cheque-dd.edit'])
    ->name('cheque-dd-details.update');


    /*
    |--------------------------------------------------------------------------
    | Deposit
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/cheque-dd-details/{chequeDdDetail}/deposit',
        [FeeChequeDdDetailController::class, 'deposit']
    )
    ->middleware(['auth', 'permission:cheque-dd.deposit'])
    ->name('cheque-dd-details.deposit');


    /*
    |--------------------------------------------------------------------------
    | Clear
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/cheque-dd-details/{chequeDdDetail}/clear',
        [FeeChequeDdDetailController::class, 'clear']
    )
    ->middleware(['auth', 'permission:cheque-dd.clear'])
    ->name('cheque-dd-details.clear');


    /*
    |--------------------------------------------------------------------------
    | Bounce
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/cheque-dd-details/{chequeDdDetail}/bounce',
        [FeeChequeDdDetailController::class, 'bounce']
    )
    ->middleware(['auth', 'permission:cheque-dd.bounce'])
    ->name('cheque-dd-details.bounce');


    /*
    |--------------------------------------------------------------------------
    | Cancel Tracking
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/fees/cheque-dd-details/{chequeDdDetail}/cancel',
        [FeeChequeDdDetailController::class, 'cancel']
    )
    ->middleware(['auth', 'permission:cheque-dd.cancel'])
    ->name('cheque-dd-details.cancel');  
    

    Route::get(
        '/students/masters/tc-reasons',
        [TcReasonController::class, 'index']
    )
    ->middleware('permission:tc-reason.view')
    ->name('tc-reasons.index');


    Route::get(
        '/students/masters/tc-reasons/create',
        [TcReasonController::class, 'create']
    )
    ->middleware('permission:tc-reason.create')
    ->name('tc-reasons.create');


    Route::post(
        '/students/masters/tc-reasons',
        [TcReasonController::class, 'store']
    )
    ->middleware('permission:tc-reason.create')
    ->name('tc-reasons.store');


    Route::get(
        '/students/masters/tc-reasons/{tcReason}/edit',
        [TcReasonController::class, 'edit']
    )
    ->middleware('permission:tc-reason.edit')
    ->name('tc-reasons.edit');


    Route::put(
        '/students/masters/tc-reasons/{tcReason}',
        [TcReasonController::class, 'update']
    )
    ->middleware('permission:tc-reason.edit')
    ->name('tc-reasons.update');


    Route::delete(
        '/students/masters/tc-reasons/{tcReason}',
        [TcReasonController::class, 'destroy']
    )
    ->middleware('permission:tc-reason.delete')
    ->name('tc-reasons.destroy');

    Route::get(
        '/students/masters/tc-remark-options',
        [TcRemarkOptionController::class, 'index']
    )
    ->middleware('permission:tc-remark-option.view')
    ->name('tc-remark-options.index');


    Route::get(
        '/students/masters/tc-remark-options/create',
        [TcRemarkOptionController::class, 'create']
    )
    ->middleware('permission:tc-remark-option.create')
    ->name('tc-remark-options.create');


    Route::post(
        '/students/masters/tc-remark-options',
        [TcRemarkOptionController::class, 'store']
    )
    ->middleware('permission:tc-remark-option.create')
    ->name('tc-remark-options.store');


    Route::get(
        '/students/masters/tc-remark-options/{tcRemarkOption}/edit',
        [TcRemarkOptionController::class, 'edit']
    )
    ->middleware('permission:tc-remark-option.edit')
    ->name('tc-remark-options.edit');


    Route::put(
        '/students/masters/tc-remark-options/{tcRemarkOption}',
        [TcRemarkOptionController::class, 'update']
    )
    ->middleware('permission:tc-remark-option.edit')
    ->name('tc-remark-options.update');


    Route::delete(
        '/students/masters/tc-remark-options/{tcRemarkOption}',
        [TcRemarkOptionController::class, 'destroy']
    )
    ->middleware('permission:tc-remark-option.delete')
    ->name('tc-remark-options.destroy');

    
    Route::get(
        '/students/masters/tc-last-result-options',
        [TcLastResultOptionController::class, 'index']
    )
    ->middleware('permission:tc-last-result-option.view')
    ->name('tc-last-result-options.index');

    Route::get(
        '/students/masters/tc-last-result-options/create',
        [TcLastResultOptionController::class, 'create']
    )
    ->middleware('permission:tc-last-result-option.create')
    ->name('tc-last-result-options.create');

    Route::post(
        '/students/masters/tc-last-result-options',
        [TcLastResultOptionController::class, 'store']
    )
    ->middleware('permission:tc-last-result-option.create')
    ->name('tc-last-result-options.store');

    Route::get(
        '/students/masters/tc-last-result-options/{tcLastResultOption}/edit',
        [TcLastResultOptionController::class, 'edit']
    )
    ->middleware('permission:tc-last-result-option.edit')
    ->name('tc-last-result-options.edit');

    Route::put(
        '/students/masters/tc-last-result-options/{tcLastResultOption}',
        [TcLastResultOptionController::class, 'update']
    )
    ->middleware('permission:tc-last-result-option.edit')
    ->name('tc-last-result-options.update');

    Route::delete(
        '/students/masters/tc-last-result-options/{tcLastResultOption}',
        [TcLastResultOptionController::class, 'destroy']
    )
    ->middleware('permission:tc-last-result-option.delete')
    ->name('tc-last-result-options.destroy');

    Route::get(
        '/students/masters/promotion-statuses',
        [PromotionStatusController::class, 'index']
    )
    ->middleware('permission:promotion-status.view')
    ->name('promotion-statuses.index');


    Route::get(
        '/students/masters/promotion-statuses/create',
        [PromotionStatusController::class, 'create']
    )
    ->middleware('permission:promotion-status.create')
    ->name('promotion-statuses.create');


    Route::post(
        '/students/masters/promotion-statuses',
        [PromotionStatusController::class, 'store']
    )
    ->middleware('permission:promotion-status.create')
    ->name('promotion-statuses.store');


    Route::get(
        '/students/masters/promotion-statuses/{promotionStatus}/edit',
        [PromotionStatusController::class, 'edit']
    )
    ->middleware('permission:promotion-status.edit')
    ->name('promotion-statuses.edit');


    Route::put(
        '/students/masters/promotion-statuses/{promotionStatus}',
        [PromotionStatusController::class, 'update']
    )
    ->middleware('permission:promotion-status.edit')
    ->name('promotion-statuses.update');


    Route::delete(
        '/students/masters/promotion-statuses/{promotionStatus}',
        [PromotionStatusController::class, 'destroy']
    )
    ->middleware('permission:promotion-status.delete')
    ->name('promotion-statuses.destroy');

    Route::get(
        '/admission/masters/communication-modes',
        [AdmissionCommunicationModeController::class, 'index']
    )
        ->middleware('permission:admission-communication-mode.view')
        ->name('admission-communication-modes.index');


    Route::get(
        '/admission/masters/communication-modes/create',
        [AdmissionCommunicationModeController::class, 'create']
    )
        ->middleware('permission:admission-communication-mode.create')
        ->name('admission-communication-modes.create');


    Route::post(
        '/admission/masters/communication-modes',
        [AdmissionCommunicationModeController::class, 'store']
    )
        ->middleware('permission:admission-communication-mode.create')
        ->name('admission-communication-modes.store');


    Route::get(
        '/admission/masters/communication-modes/{admissionCommunicationMode}/edit',
        [AdmissionCommunicationModeController::class, 'edit']
    )
        ->middleware('permission:admission-communication-mode.edit')
        ->name('admission-communication-modes.edit');


    Route::put(
        '/admission/masters/communication-modes/{admissionCommunicationMode}',
        [AdmissionCommunicationModeController::class, 'update']
    )
        ->middleware('permission:admission-communication-mode.edit')
        ->name('admission-communication-modes.update');


    Route::delete(
        '/admission/masters/communication-modes/{admissionCommunicationMode}',
        [AdmissionCommunicationModeController::class, 'destroy']
    )
        ->middleware('permission:admission-communication-mode.delete')
        ->name('admission-communication-modes.destroy');

    Route::get(
        '/admission/masters/information-sources',
        [AdmissionInformationSourceController::class, 'index']
    )->middleware('permission:admission-information-source.view')
     ->name('admission-information-sources.index');

    Route::get(
        '/admission/masters/information-sources/create',
        [AdmissionInformationSourceController::class, 'create']
    )->middleware('permission:admission-information-source.create')
     ->name('admission-information-sources.create');

    Route::post(
        '/admission/masters/information-sources',
        [AdmissionInformationSourceController::class, 'store']
    )->middleware('permission:admission-information-source.create')
     ->name('admission-information-sources.store');

    Route::get(
        '/admission/masters/information-sources/{admissionInformationSource}/edit',
        [AdmissionInformationSourceController::class, 'edit']
    )->middleware('permission:admission-information-source.edit')
     ->name('admission-information-sources.edit');

    Route::put(
        '/admission/masters/information-sources/{admissionInformationSource}',
        [AdmissionInformationSourceController::class, 'update']
    )->middleware('permission:admission-information-source.edit')
     ->name('admission-information-sources.update');

    Route::delete(
        '/admission/masters/information-sources/{admissionInformationSource}',
        [AdmissionInformationSourceController::class, 'destroy']
    )->middleware('permission:admission-information-source.delete')
     ->name('admission-information-sources.destroy');  
     
     Route::get(
        '/admission/setup/number-schemes',
        [AdmissionNumberSchemeController::class, 'index']
    )
        ->middleware('permission:admission-number-scheme.view')
        ->name('admission-number-schemes.index');

    Route::get(
        '/admission/setup/number-schemes/{id}/edit',
        [AdmissionNumberSchemeController::class, 'edit']
    )
        ->middleware('permission:admission-number-scheme.edit')
        ->name('admission-number-schemes.edit');

    Route::put(
        '/admission/setup/number-schemes/{id}',
        [AdmissionNumberSchemeController::class, 'update']
    )
        ->middleware('permission:admission-number-scheme.edit')
        ->name('admission-number-schemes.update');

    Route::get(
        '/admission/setup/class-wise', 
        [AdmissionSetupController::class, 'index']
    )
        ->middleware('permission:admission-setup.view')
        ->name('admission-setups.index');

    Route::post(
        '/admission/setup/class-wise/initiate', 
        [AdmissionSetupController::class, 'initiate']
    )
        ->middleware('permission:admission-setup.create')
        ->name('admission-setups.initiate');

    Route::get(
        '/admission/setup/class-wise/{admissionSetup}/edit', 
        [AdmissionSetupController::class, 'edit']
    )
        ->middleware('permission:admission-setup.edit')
        ->name('admission-setups.edit');
    
    Route::put(
        '/admission/setup/class-wise/{admissionSetup}', 
        [AdmissionSetupController::class, 'update']
    )
        ->middleware('permission:admission-setup.edit')
        ->name('admission-setups.update'); 
        
    Route::get('/admission/candidates', [AdmissionCandidateController::class, 'index'])
        ->middleware('permission:admission-candidate.view')
        ->name('admission-candidates.index');

    Route::get('/admission/candidates/create', [AdmissionCandidateController::class, 'create'])
        ->middleware('permission:admission-candidate.create')
        ->name('admission-candidates.create');

    Route::post('/admission/candidates', [AdmissionCandidateController::class, 'store'])
        ->middleware('permission:admission-candidate.create')
        ->name('admission-candidates.store');

    Route::get('/admission/candidates/{candidate}/edit', [AdmissionCandidateController::class, 'edit'])
        ->middleware('permission:admission-candidate.edit')
        ->name('admission-candidates.edit');

    Route::put('/admission/admission/candidates/{candidate}', [AdmissionCandidateController::class, 'update'])
        ->middleware('permission:admission-candidate.edit')
        ->name('admission-candidates.update');

    Route::get('/admission/candidates/{candidate}/status-track', [AdmissionCandidateController::class, 'track'])
        ->middleware('permission:admission-candidate.view')
        ->name('admission-candidates.track');

    Route::delete('/admission/candidates/{candidate}', [AdmissionCandidateController::class, 'destroy'])
        ->middleware('permission:admission-candidate.delete')
        ->name('admission-candidates.destroy');

});


Route::middleware('auth')->prefix('admission')->group(function () {
 Route::get('form-sales', [AdmissionFormSaleController::class,'index'])->middleware('permission:admission-form-sale.view')->name('admission-form-sales.index');
 Route::get('form-sales/create', [AdmissionFormSaleController::class,'create'])->middleware('permission:admission-form-sale.create')->name('admission-form-sales.create');
 Route::post('form-sales', [AdmissionFormSaleController::class,'store'])->middleware('permission:admission-form-sale.create')->name('admission-form-sales.store');
 Route::get('form-sales/export', [AdmissionFormSaleController::class,'export'])->middleware('permission:admission-form-sale.view')->name('admission-form-sales.export');
 Route::post('form-sales/bulk', [AdmissionFormSaleController::class,'bulk'])->middleware('permission:admission-form-sale.edit')->name('admission-form-sales.bulk');
 Route::get('form-sales/{sale}/edit', [AdmissionFormSaleController::class,'edit'])->middleware('permission:admission-form-sale.edit')->name('admission-form-sales.edit');
 Route::put('form-sales/{sale}', [AdmissionFormSaleController::class,'update'])->middleware('permission:admission-form-sale.edit')->name('admission-form-sales.update');
});


Route::middleware(['auth','role:Teacher|Super Admin'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/dashboard', [TeacherPortalController::class,'dashboard'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-dashboard.view')->name('dashboard');
    Route::get('/profile', [TeacherPortalController::class,'profile'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-profile.view')->name('profile');
    Route::get('/students', [TeacherPortalController::class,'students'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-students.view')->name('students');

    Route::get('/attendance',[TeacherAttendanceController::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance.view')->name('attendance.index');
    Route::post('/attendance',[TeacherAttendanceController::class,'store'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance.save')->name('attendance.store');
    Route::get('/attendance/monthly-report',[TeacherAttendanceController::class,'report'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance.view')->name('attendance.report');

    Route::get('/attendance/reports/{report}',[TeacherAttendanceReportController::class,'index'])
        ->where('report','detail|percentage|absentees')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance.view')->name('attendance.reports');

    Route::get('period-attendance',[TeacherPeriodAttendanceController::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-period-attendance.view')->name('period-attendance.index');
    Route::post('period-attendance',[TeacherPeriodAttendanceController::class,'store'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-period-attendance.save')->name('period-attendance.store');
    Route::get('student-leaves',[TeacherStudentLeaveController::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-leaves.view')->name('student-leaves.index');
    Route::post('student-leaves',[TeacherStudentLeaveController::class,'store'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-leaves.create')->name('student-leaves.store');
    Route::patch('student-leaves/{leave}/review',[TeacherStudentLeaveController::class,'review'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-leaves.review')->name('student-leaves.review');    
    
});


Route::middleware(['auth'])->prefix('teacher-management')->group(function () {
    Route::get('/assignments', [TeacherAssignmentController::class,'index'])->middleware('permission:teacher-assignment.view')->name('teacher-assignments.index');
    Route::get('/assignments/create', [TeacherAssignmentController::class,'create'])->middleware('permission:teacher-assignment.create')->name('teacher-assignments.create');
    Route::post('/assignments', [TeacherAssignmentController::class,'store'])->middleware('permission:teacher-assignment.create')->name('teacher-assignments.store');
    Route::get('/assignments/{assignment}/edit', [TeacherAssignmentController::class,'edit'])->middleware('permission:teacher-assignment.edit')->name('teacher-assignments.edit');
    Route::put('/assignments/{assignment}', [TeacherAssignmentController::class,'update'])->middleware('permission:teacher-assignment.edit')->name('teacher-assignments.update');
    Route::delete('/assignments/{assignment}', [TeacherAssignmentController::class,'destroy'])->middleware('permission:teacher-assignment.delete')->name('teacher-assignments.destroy');
});

Route::middleware(['auth'])->prefix('teacher/classwork')->name('teacher.classwork.')->group(function () {
 Route::get('/',[TeacherClassworkController::class,'index'])->middleware('role:Teacher|Super Admin|Admin')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.view')->name('index');
 Route::get('/create',[TeacherClassworkController::class,'create'])->middleware('role:Teacher|Super Admin')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.create')->name('create');
 Route::post('/',[TeacherClassworkController::class,'store'])->middleware('role:Teacher|Super Admin')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.create')->name('store');
 Route::get('/{classwork}/edit',[TeacherClassworkController::class,'edit'])->middleware('role:Teacher|Super Admin')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.edit')->name('edit');
 Route::put('/{classwork}',[TeacherClassworkController::class,'update'])->middleware('role:Teacher|Super Admin')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.edit')->name('update');
 Route::patch('/{classwork}/review',[TeacherClassworkController::class,'review'])->middleware('permission:teacher-classwork.review')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-classwork.review')->name('review');
});

Route::middleware(['auth','role:Teacher|Super Admin|Admin'])->prefix('teacher/examination')->name('teacher.examination.')->group(function(){
 Route::get('/',[TeacherExaminationController::class,'index'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-assessment.view')->name('index');
 Route::get('/create',[TeacherExaminationController::class,'create'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-assessment.create')->name('create');
 Route::post('/',[TeacherExaminationController::class,'store'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-assessment.create')->name('store');
 Route::get('/remarks',[TeacherExaminationController::class,'remarks'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-term-remarks.view')->name('remarks');
 Route::post('/remarks',[TeacherExaminationController::class,'saveRemarks'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-term-remarks.save')->name('remarks.save');
 Route::get('/{id}/marks',[TeacherExaminationController::class,'marks'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-marks.view')->name('marks');
 Route::post('/{id}/marks',[TeacherExaminationController::class,'saveMarks'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-marks.save')->name('marks.save');
});


Route::middleware(['auth','role:Teacher|Super Admin|Admin'])->prefix('teacher/examination')->name('teacher.examination.')->group(function(){
 Route::get('/health',[TeacherExaminationExtensionController::class,'health'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-health.view')->name('health');
 Route::post('/health',[TeacherExaminationExtensionController::class,'saveHealth'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-health.save')->name('health.save');
 Route::get('/skills',[TeacherExaminationExtensionController::class,'skills'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-skills.view')->name('skills');
 Route::post('/skills/add',[TeacherExaminationExtensionController::class,'addSkill'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-skills.save')->name('skills.add');
 Route::post('/skills/save',[TeacherExaminationExtensionController::class,'saveSkills'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-skills.save')->name('skills.save');
 Route::get('/student-reports',[TeacherExaminationExtensionController::class,'reports'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-reports.view')->name('student-reports');
});

Route::middleware(['auth','role:Teacher|Super Admin|Admin'])->prefix('teacher/communication')
 ->name('teacher.communication.')->group(function(){
  Route::get('/inbox',[TeacherCommunicationController::class,'inbox'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-messages.view')->name('inbox');
  Route::get('/sent',[TeacherCommunicationController::class,'sent'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-messages.view')->name('sent');
  Route::get('/compose',[TeacherCommunicationController::class,'compose'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-messages.send')->name('compose');
  Route::post('/send',[TeacherCommunicationController::class,'send'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-messages.send')->name('send');
  Route::get('/message/{message}',[TeacherCommunicationController::class,'showMessage'])->whereNumber('message')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-messages.view')->name('message');
  Route::get('/notices/{type}',[TeacherCommunicationController::class,'notices'])->where('type','circular|broadcast|newsletter')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-communication.view')->name('notices');
  Route::get('/notices/{type}/create',[TeacherCommunicationController::class,'createNotice'])->where('type','circular|broadcast|newsletter')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-communication.create')->name('notices.create');
  Route::post('/notices/{type}',[TeacherCommunicationController::class,'storeNotice'])->where('type','circular|broadcast|newsletter')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-communication.create')->name('notices.store');
  Route::get('/remarks',[TeacherCommunicationController::class,'remarks'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-remarks.view')->name('remarks');
  Route::post('/remarks',[TeacherCommunicationController::class,'storeRemark'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-student-remarks.save')->name('remarks.store');
 });

Route::middleware(['auth','role:Teacher|Admin|Super Admin'])
 ->prefix('teacher/library')->name('teacher.library.')->group(function(){
  Route::get('/search',[TeacherLibraryController::class,'search'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library.view')->name('search');
  Route::get('/issued',[TeacherLibraryController::class,'issued'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library.view')->name('issued');
  Route::get('/history',[TeacherLibraryController::class,'history'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library.view')->name('history');
  Route::get('/catalog',[TeacherLibraryController::class,'catalog'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library-admin.view')->name('catalog');
  Route::post('/catalog',[TeacherLibraryController::class,'storeBook'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library-admin.create')->name('catalog.store');
  Route::get('/issue',[TeacherLibraryController::class,'issueForm'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library-admin.issue')->name('issue');
  Route::post('/issue',[TeacherLibraryController::class,'issue'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library-admin.issue')->name('issue.store');
  Route::post('/return/{loan}',[TeacherLibraryController::class,'returnBook'])->whereNumber('loan')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-library-admin.return')->name('return');
 });


 Route::middleware(['auth','role:Teacher|Admin|Super Admin'])->prefix('teacher/staff-attendance')
 ->name('teacher.staff-attendance.')->group(function(){
  Route::get('/daily',[TeacherStaffAttendanceController::class,'daily'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-attendance.view')->name('daily');
  Route::post('/daily',[TeacherStaffAttendanceController::class,'mark'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-attendance.save')->name('daily.mark');
  Route::get('/monthly',[TeacherStaffAttendanceController::class,'monthly'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-attendance.view')->name('monthly');
  Route::get('/leaves',[TeacherStaffAttendanceController::class,'leaves'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-leave.view')->name('leaves');
  Route::post('/leaves',[TeacherStaffAttendanceController::class,'requestLeave'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-leave.create')->name('leaves.store');
  Route::get('/changes',[TeacherStaffAttendanceController::class,'changes'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance-changes.view')->name('changes');
  Route::post('/changes',[TeacherStaffAttendanceController::class,'requestChange'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-attendance-changes.create')->name('changes.store');
  Route::post('/review/{kind}/{id}',[TeacherStaffAttendanceController::class,'review'])
   ->where(['kind'=>'leave|change','id'=>'[0-9]+'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-staff-review.review')->name('review');
 });

 Route::middleware(['auth','role:Teacher|Admin|Super Admin'])->prefix('teacher/payroll')
 ->name('teacher.payroll.')->group(function(){
  Route::get('/balances',[TeacherPayrollExtensionController::class,'balances'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-leave-balances.view')->name('balances');
  Route::post('/balances',[TeacherPayrollExtensionController::class,'saveEntitlement'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-leave-balances.save')->name('balances.store');
  Route::get('/investments',[TeacherPayrollExtensionController::class,'investments'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-investments.view')->name('investments');
  Route::post('/investments',[TeacherPayrollExtensionController::class,'saveInvestment'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-investments.create')->name('investments.store');
  Route::get('/resignations',[TeacherPayrollExtensionController::class,'resignations'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-resignations.view')->name('resignations');
  Route::post('/resignations',[TeacherPayrollExtensionController::class,'saveResignation'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-resignations.create')->name('resignations.store');
  Route::post('/review/{kind}/{id}',[TeacherPayrollExtensionController::class,'review'])
   ->where(['kind'=>'investment|resignation','id'=>'[0-9]+'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-payroll-review.review')->name('review');
  Route::get('/summary',[TeacherPayrollExtensionController::class,'summary'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-payroll-summary.view')->name('summary');
 });

Route::middleware(['auth','role:Teacher|Admin|Super Admin'])->prefix('teacher/performance')
 ->name('teacher.performance.')->group(function(){
  Route::get('/self',[TeacherPerformanceController::class,'selfIndex'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-self-performance.view')->name('self');
  Route::get('/team',[TeacherPerformanceController::class,'teamIndex'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-team-performance.view')->name('team');
  Route::get('/create/{type}',[TeacherPerformanceController::class,'create'])->where('type','self|team')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-performance.create')->name('create');
  Route::post('/create/{type}',[TeacherPerformanceController::class,'store'])->where('type','self|team')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-performance.create')->name('store');
  Route::get('/review/{review}',[TeacherPerformanceController::class,'show'])->whereNumber('review')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-performance.view')->name('show');
  Route::post('/review/{review}',[TeacherPerformanceController::class,'review'])->whereNumber('review')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-performance.review')->name('review');
 });


 Route::middleware(['auth','role:Teacher|Admin|Super Admin'])->prefix('teacher/operations')->name('teacher.operations.')->group(function(){
 Route::get('/gallery',[TeacherOperationsController::class,'gallery'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-gallery.view')->name('gallery');
 Route::post('/gallery',[TeacherOperationsController::class,'upload'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-gallery.create')->name('gallery.upload');
 Route::delete('/gallery/{id}',[TeacherOperationsController::class,'deleteImage'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-gallery.delete')->name('gallery.delete');
 Route::get('/inventory',[TeacherOperationsController::class,'inventory'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-inventory.view')->name('inventory');
 Route::post('/inventory/items',[TeacherOperationsController::class,'addItem'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-inventory.manage')->name('inventory.items');
 Route::post('/inventory/requests',[TeacherOperationsController::class,'requestItem'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-inventory.create')->name('inventory.request');
 Route::post('/inventory/requests/{id}/review',[TeacherOperationsController::class,'reviewItem'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-inventory.review')->name('inventory.review');
 Route::get('/tickets',[TeacherOperationsController::class,'tickets'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-tickets.view')->name('tickets');
 Route::post('/tickets',[TeacherOperationsController::class,'createTicket'])->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-tickets.create')->name('tickets.store');
 Route::post('/tickets/{id}',[TeacherOperationsController::class,'updateTicket'])->whereNumber('id')->middleware(\App\Http\Middleware\TeacherPermission::class.':teacher-tickets.manage')->name('tickets.update');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/admission/dashboard', [ModuleDashboardController::class, 'admission'])
        ->name('admission.dashboard');
    /*Route::get('/student-information/dashboard', [ModuleDashboardController::class, 'students'])
        ->name('student-information.dashboard');*/
});


Route::middleware(['auth'])->prefix('hr-payroll')
 ->name('hr-payroll.')->group(function(){
  Route::get('/masters/{category}',[HrPayrollMasterController::class,'index'])->name('masters.index');
  Route::get('/masters/{category}/create',[HrPayrollMasterController::class,'create'])->name('masters.create');
  Route::post('/masters/{category}',[HrPayrollMasterController::class,'store'])->name('masters.store');
  Route::get('/masters/{category}/{id}/edit',[HrPayrollMasterController::class,'edit'])->whereNumber('id')->name('masters.edit');
  Route::put('/masters/{category}/{id}',[HrPayrollMasterController::class,'update'])->whereNumber('id')->name('masters.update');
  Route::delete('/masters/{category}/{id}',[HrPayrollMasterController::class,'destroy'])->whereNumber('id')->name('masters.destroy');
 });

Route::middleware(['auth'])->prefix('hr-payroll/processing')->name('hr-payroll.processing.')->group(function(){
 Route::get('/payslips',[HrPayrollProcessingController::class,'slips'])->name('slips');
 Route::get('/payslips/{id}',[HrPayrollProcessingController::class,'showSlip'])->whereNumber('id')->name('slips.show');
 Route::group([],function(){
  Route::get('/profiles',[HrPayrollProcessingController::class,'profiles'])->name('profiles');
  Route::post('/profiles',[HrPayrollProcessingController::class,'saveProfile'])->name('profiles.save');
  Route::get('/advances',[HrPayrollProcessingController::class,'advances'])->name('advances');
  Route::post('/advances',[HrPayrollProcessingController::class,'saveAdvance'])->name('advances.save');
  Route::post('/advances/{id}/review',[HrPayrollProcessingController::class,'reviewAdvance'])->whereNumber('id')->name('advances.review');
  Route::get('/adjustments',[HrPayrollProcessingController::class,'adjustments'])->name('adjustments');
  Route::post('/adjustments',[HrPayrollProcessingController::class,'saveAdjustment'])->name('adjustments.save');
  Route::delete('/adjustments/{id}',[HrPayrollProcessingController::class,'deleteAdjustment'])->whereNumber('id')->name('adjustments.delete');
  Route::get('/runs',[HrPayrollProcessingController::class,'runs'])->name('runs');
  Route::post('/runs',[HrPayrollProcessingController::class,'generate'])->name('runs.generate');
  Route::post('/runs/{id}/finalize',[HrPayrollProcessingController::class,'finalize'])->whereNumber('id')->name('runs.finalize');
 });
});


Route::middleware(['auth'])->prefix('hr-payroll/attendance')
 ->name('hr-payroll.attendance.')->group(function(){
  Route::get('/daily',[HrAttendancePhase3Controller::class,'attendance'])->name('daily');
  Route::post('/daily',[HrAttendancePhase3Controller::class,'saveAttendance'])->name('daily.store');
  Route::get('/shifts',[HrAttendancePhase3Controller::class,'shifts'])->name('shifts');
  Route::post('/shifts',[HrAttendancePhase3Controller::class,'saveShift'])->name('shifts.store');
  Route::get('/overtime',[HrAttendancePhase3Controller::class,'overtime'])->name('overtime');
  Route::get('/paid-days',[HrAttendancePhase3Controller::class,'paidDays'])->name('paid-days');
  Route::post('/paid-days/calculate',[HrAttendancePhase3Controller::class,'calculatePaidDays'])->name('paid-days.calculate');
  Route::post('/paid-days/override',[HrAttendancePhase3Controller::class,'overridePaidDays'])->name('paid-days.override');
 });


Route::middleware('auth')->prefix('employee-information')->name('employee-info.')->group(function(){
 Route::get('/dashboard',[EIC::class,'dashboard'])->name('dashboard');
 Route::get('/employees',[EIC::class,'index'])->name('index');
 Route::get('/employees/create',[EIC::class,'create'])->name('create');
 Route::post('/employees',[EIC::class,'store'])->name('store');
 Route::get('/employees/{id}/edit',[EIC::class,'edit'])->whereNumber('id')->name('edit');
 Route::put('/employees/{id}',[EIC::class,'update'])->whereNumber('id')->name('update');
 Route::delete('/employees/{id}',[EIC::class,'destroy'])->whereNumber('id')->name('destroy');
 Route::get('/certificates',[EIC::class,'certificates'])->name('certificates');
 Route::post('/certificates',[EIC::class,'certificateStore'])->name('certificates.store');
 Route::get('/certificates/{id}/download',[EIC::class,'certificateDownload'])->whereNumber('id')->name('certificates.download');
 Route::delete('/certificates/{id}',[EIC::class,'certificateDestroy'])->whereNumber('id')->name('certificates.destroy');
 Route::get('/reports',[EIC::class,'reports'])->name('reports');
 Route::get('/{type}',[EIC::class,'eventIndex'])->name('events');
 Route::post('/{type}',[EIC::class,'eventStore'])->name('events.store');
 Route::delete('/{type}/{id}',[EIC::class,'eventDestroy'])->whereNumber('id')->name('events.destroy');
}); 


Route::get('/transport-fees', [\App\Http\Controllers\TransportFeeController::class,'index'])->middleware('auth')->name('transport.index');
Route::post('/transport-fees/routes', [\App\Http\Controllers\TransportFeeController::class,'saveRoute'])->middleware('auth')->name('transport.routes.save');
Route::post('/transport-fees/assign', [\App\Http\Controllers\TransportFeeController::class,'assign'])->middleware('auth')->name('transport.assign');

Route::post('/transport-fees/stops', [\App\Http\Controllers\TransportFeeController::class,'saveStop'])->middleware('auth')->name('transport.stops.save');


Route::get('/user-management/activity-logs', [UserActivityLogController::class, 'index'])->name('user-activity-logs.index');
Route::get('/user-management/activity-logs/export', [UserActivityLogController::class, 'export'])->name('user-activity-logs.export');


Route::middleware(['auth', 'role:Super Admin|Admin'])
    ->prefix('student-app-logins')
    ->name('student-app-logins.')
    ->group(function () {

        Route::get('/', [StudentAppLoginController::class, 'index'])
            ->name('index');

        Route::post('/generate', [StudentAppLoginController::class, 'generate'])
            ->name('generate');

        Route::post('/generate-filtered', [StudentAppLoginController::class, 'generateFiltered'])
            ->name('generate-filtered');

        Route::post('/{id}/reset', [StudentAppLoginController::class, 'reset'])
            ->whereNumber('id')
            ->name('reset');

        Route::post('/{id}/toggle', [StudentAppLoginController::class, 'toggle'])
            ->whereNumber('id')
            ->name('toggle');

    });

// RBAC administration routes
require __DIR__.'/access.php';

require __DIR__.'/accounts.php';

require __DIR__.'/accounts_vendors.php';

require __DIR__.'/accounts_salary.php';

require __DIR__.'/accounts_ledger.php';

require __DIR__.'/accounts_reports.php';

require __DIR__.'/student_notices.php';

require __DIR__.'/front_office.php';

require __DIR__.'/admission_analytics.php';



require __DIR__.'/teacher_api.php';

require __DIR__.'/student_academic_api.php';

require __DIR__.'/teacher_classwork_notice_api.php';

require __DIR__.'/student_notice_api.php'; 

require __DIR__.'/inventory_store.php';

require __DIR__.'/academic_management.php';

require __DIR__.'/hr_dashboard.php';

require __DIR__.'/library_centre.php';

require __DIR__.'/library_digital.php';

require __DIR__.'/transport_operations.php';

require __DIR__.'/online_fee_admin.php';

require __DIR__.'/academic_coordinators.php';

require __DIR__.'/teacher_monitoring.php';

require __DIR__.'/coordinator_monitoring.php';

require __DIR__.'/academic_activity_monitoring.php';

require __DIR__.'/academic_progress_monitoring.php';

require __DIR__.'/teacher_academic_planning.php';

require __DIR__.'/teacher_tasks.php';

require __DIR__.'/principal.php';

require __DIR__.'/academic_analytics.php';

require __DIR__.'/on_demand_fees.php';

// require __DIR__.'/fee_advances.php';

require __DIR__.'/daily_cashflow.php';

require __DIR__.'/fee_receipt_edit.php';







require __DIR__."/student_fee_overrides.php";
