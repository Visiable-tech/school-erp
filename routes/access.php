<?php
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','role:Super Admin'])->prefix('access')->name('access.')->group(function () {
    Route::get('roles', [RoleManagementController::class,'index'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.view')->name('roles.index');
    Route::get('roles/create', [RoleManagementController::class,'create'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.create')->name('roles.create');
    Route::post('roles', [RoleManagementController::class,'store'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.create')->name('roles.store');
    Route::get('roles/{role}/edit', [RoleManagementController::class,'edit'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.edit')->name('roles.edit');
    Route::put('roles/{role}', [RoleManagementController::class,'update'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.edit')->name('roles.update');
    Route::delete('roles/{role}', [RoleManagementController::class,'destroy'])->middleware(\App\Http\Middleware\SystemPermission::class.':role.delete')->name('roles.destroy');

});

Route::middleware(['auth','role:Super Admin|Admin'])->prefix('access')->name('access.')->group(function () {
    Route::get('users', [UserManagementController::class,'index'])->middleware(\App\Http\Middleware\SystemPermission::class.':user.view')->name('users.index');
    Route::get('users/create', [UserManagementController::class,'create'])->middleware(\App\Http\Middleware\SystemPermission::class.':user.create')->name('users.create');
    Route::post('users', [UserManagementController::class,'store'])->middleware(\App\Http\Middleware\SystemPermission::class.':user.create')->name('users.store');
    Route::get('users/{user}/edit', [UserManagementController::class,'edit'])->middleware(\App\Http\Middleware\SystemPermission::class.':user.edit')->name('users.edit');
    Route::put('users/{user}', [UserManagementController::class,'update'])->middleware(\App\Http\Middleware\SystemPermission::class.':user.edit')->name('users.update');
});
