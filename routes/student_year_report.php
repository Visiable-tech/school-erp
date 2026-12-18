<?php

use Illuminate\Support\Facades\Route;

Route::get('/students/year-wise', [\App\Http\Controllers\StudentYearReportController::class, 'index'])
    ->middleware(['auth', 'permission:student.view'])
    ->name('students.year-report');
