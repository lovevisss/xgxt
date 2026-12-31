<?php

use App\Http\Controllers\AdminLoginLogController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CasAuthController;
use App\Http\Controllers\CounselorAssignmentController;
use App\Http\Controllers\SnippetController;
use App\Http\Controllers\StudentAccessPermissionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDataImportController;
use App\Http\Controllers\StudentFamilyController;
use App\Http\Controllers\SyncTaskController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/auth/cas/redirect', [CasAuthController::class, 'redirect'])->middleware('guest')->name('cas.redirect');
Route::get('/auth/cas/callback', [CasAuthController::class, 'callback'])->middleware('guest')->name('cas.callback');
Route::get('/auth/cas/logout', [CasAuthController::class, 'logout'])->middleware('auth')->name('cas.logout');

Route::prefix(config('cas.routes.prefix', 'sso'))
    ->middleware(config('cas.routes.middleware', ['web']))
    ->group(function (): void {
        Route::match(['GET', 'POST'], '/slo', [CasAuthController::class, 'slo'])
            ->withoutMiddleware([VerifyCsrfToken::class])
            ->name(config('cas.routes.names.slo', 'cas.slo'));
        Route::post('/userOnlineDetect', [CasAuthController::class, 'userOnlineDetect'])
            ->name(config('cas.routes.names.user_online_detect', 'cas.user-online-detect'));
    });

Route::middleware(['cas.auth', 'admin.auth'])->group(function (): void {
    Route::resource('snippets', SnippetController::class);
    Route::get('/snippets/{snippet}/fork', [SnippetController::class, 'create'])->name('snippets.fork');

    Route::view('/students', 'students')->name('students.page');
    Route::view('/graduates', 'graduates')->name('graduates.page');
    Route::get('/graduates/data', [StudentController::class, 'graduatesData'])->name('graduates.index');
    Route::get('/students/data', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/filters', [StudentController::class, 'filters'])->name('students.filters');
    Route::get('/students/dormitories/{ssh}', [StudentController::class, 'dormitory'])->name('students.dormitory');
    Route::get('/students/profile/{xgh}', [StudentController::class, 'profile'])->name('students.profile');
    Route::get('/students/data/{xgh}', [StudentController::class, 'show'])->name('students.show');
    Route::put('/students/data/{xgh}', [StudentController::class, 'update'])->name('students.update');

    Route::view('/student-families', 'student-families')->name('student-families.page');
    Route::get('/student-families/data', [StudentFamilyController::class, 'index'])->name('student-families.index');
    Route::get('/student-families/data/{id}', [StudentFamilyController::class, 'show'])->name('student-families.show');
    Route::put('/student-families/data/{id}', [StudentFamilyController::class, 'update'])->name('student-families.update');

    Route::get('/student-imports', [StudentDataImportController::class, 'page'])->name('student-imports.page');
    Route::get('/student-imports/status/{task}', [StudentDataImportController::class, 'status'])->name('student-imports.status');
    Route::get('/student-imports/status/{task}/matches', [StudentDataImportController::class, 'cadreMatches'])->name('student-imports.cadre-matches');
    Route::get('/student-imports/template/{type}', [StudentDataImportController::class, 'template'])->name('student-imports.template');
    Route::post('/student-imports/cadre-assessment/chunk', [StudentDataImportController::class, 'cadreChunk'])->name('student-imports.cadre-chunk');
    Route::post('/student-imports/cadre-assessment/complete', [StudentDataImportController::class, 'completeCadreUpload'])->name('student-imports.cadre-complete');
    Route::post('/student-imports/{type}', [StudentDataImportController::class, 'import'])->name('student-imports.import');
    Route::post('/student-imports/cadre-assessment-matches/{match}/resolve', [StudentDataImportController::class, 'resolveCadreAssessmentMatch'])->name('student-imports.cadre-assessment-matches.resolve');

    Route::get('/student-award-punishment-import', [StudentDataImportController::class, 'redirectPage'])->name('student-award-punishment-import.page');
    Route::get('/student-award-punishment-import/template', [StudentDataImportController::class, 'template'])->defaults('type', 'award_punishment')->name('student-award-punishment-import.template');
    Route::post('/student-award-punishment-import', [StudentDataImportController::class, 'import'])->defaults('type', 'award_punishment')->name('student-award-punishment-import.import');
    Route::get('/student-loans/import', [StudentDataImportController::class, 'redirectPage'])->name('student-loans.import.page');
    Route::get('/student-loans/import/template', [StudentDataImportController::class, 'template'])->defaults('type', 'loan')->name('student-loans.import.template');
    Route::post('/student-loans/import', [StudentDataImportController::class, 'import'])->defaults('type', 'loan')->name('student-loans.import');
    Route::get('/student-support/import', [StudentDataImportController::class, 'redirectPage'])->name('student-support.import.page');
    Route::get('/student-support/import/template', [StudentDataImportController::class, 'template'])->defaults('type', 'support')->name('student-support.import.template');
    Route::post('/student-support/import', [StudentDataImportController::class, 'import'])->defaults('type', 'support')->name('student-support.import');

    Route::get('/sync-tasks', [SyncTaskController::class, 'page'])->name('sync-tasks.page');
    Route::get('/sync-tasks/data', [SyncTaskController::class, 'index'])->name('sync-tasks.index');
    Route::post('/sync-tasks/data', [SyncTaskController::class, 'store'])->name('sync-tasks.store');
    Route::get('/sync-tasks/data/{task}/changes', [SyncTaskController::class, 'accountChanges'])->name('sync-tasks.account-changes');
    Route::get('/sync-tasks/data/{task}', [SyncTaskController::class, 'show'])->name('sync-tasks.show');

    Route::get('/counselors', [CounselorAssignmentController::class, 'page'])->name('counselors.page');
    Route::get('/counselors/data', [CounselorAssignmentController::class, 'index'])->name('counselors.index');
    Route::get('/counselors/staff-options', [CounselorAssignmentController::class, 'staffOptions']);
    Route::get('/counselors/delegations', [CounselorAssignmentController::class, 'delegations']);
    Route::post('/counselors/delegations', [CounselorAssignmentController::class, 'grantDelegation']);
    Route::delete('/counselors/delegations/{delegation}', [CounselorAssignmentController::class, 'endDelegation']);
    Route::post('/counselors/data', [CounselorAssignmentController::class, 'store'])->name('counselors.store');
    Route::get('/counselors/classes', [CounselorAssignmentController::class, 'classes'])->name('counselors.classes');
    Route::get('/counselors/unassigned-classes', [CounselorAssignmentController::class, 'unassignedClasses'])->name('counselors.unassigned-classes');
    Route::post('/counselors/unassigned-classes/bind', [CounselorAssignmentController::class, 'bindUnassignedClass'])->name('counselors.unassigned-classes.bind');
    Route::get('/counselors/conflicts', [CounselorAssignmentController::class, 'conflicts']);
    Route::post('/counselors/conflicts/resolve', [CounselorAssignmentController::class, 'resolveConflict']);
    Route::post('/counselors/import', [CounselorAssignmentController::class, 'import']);
    Route::get('/counselors/permissions', function () {
        abort_unless(\App\Support\CurrentUser::get()?->isSuperAdmin(), 403);

        return redirect('/admin/users?focus=counselor');
    });
    Route::get('/counselors/permissions/data', [\App\Http\Controllers\CounselorManagementPermissionController::class, 'index']);
    Route::post('/counselors/permissions/data', [\App\Http\Controllers\CounselorManagementPermissionController::class, 'save']);
    Route::delete('/counselors/permissions/{permission}', [\App\Http\Controllers\CounselorManagementPermissionController::class, 'destroy']);
    Route::put('/counselors/{user}/classes/{assignment}/match', [CounselorAssignmentController::class, 'matchClass']);
    Route::get('/counselors/{user}', [CounselorAssignmentController::class, 'show'])->name('counselors.show');
    Route::put('/counselors/{user}', [CounselorAssignmentController::class, 'update'])->name('counselors.update');
    Route::delete('/counselors/{user}', [CounselorAssignmentController::class, 'destroy'])->name('counselors.destroy');
    Route::post('/counselors/{user}/classes', [CounselorAssignmentController::class, 'addClass'])->name('counselors.classes.add');
    Route::post('/counselors/{user}/classes/bulk', [CounselorAssignmentController::class, 'addClasses']);
    Route::delete('/counselors/{user}/classes/{assignment}', [CounselorAssignmentController::class, 'removeClass'])->name('counselors.classes.remove');

    Route::get('/student-access-permissions', [StudentAccessPermissionController::class, 'page'])->name('student-access-permissions.page');
    Route::get('/student-access-permissions/data', [StudentAccessPermissionController::class, 'index'])->name('student-access-permissions.index');
    Route::post('/student-access-permissions/data', [StudentAccessPermissionController::class, 'store'])->name('student-access-permissions.store');
    Route::put('/student-access-permissions/{permission}', [StudentAccessPermissionController::class, 'update'])->name('student-access-permissions.update');
    Route::delete('/student-access-permissions/{permission}', [StudentAccessPermissionController::class, 'destroy'])->name('student-access-permissions.destroy');
    Route::post('/student-access-permissions/import', [StudentAccessPermissionController::class, 'import'])->name('student-access-permissions.import');
    Route::get('/student-access-permissions/template', [StudentAccessPermissionController::class, 'template'])->name('student-access-permissions.template');

    Route::middleware('super-admin.auth')->group(function (): void {
        Route::get('/admin/users', [AdminUserController::class, 'page'])->name('admin.users.page');
        Route::get('/admin/users/data', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::put('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.update-role');
        Route::put('/admin/staff/{staffMember}/permissions', [AdminUserController::class, 'updatePermissions'])->name('admin.staff.update-permissions');
        Route::get('/admin/login-logs', [AdminLoginLogController::class, 'page'])->name('admin.login-logs.page');
        Route::get('/admin/login-logs/data', [AdminLoginLogController::class, 'index'])->name('admin.login-logs.index');
    });
});

Route::get('/my/profile', [StudentController::class, 'myProfile'])
    ->middleware('cas.auth')->name('students.mine');

Route::get('/', function () {
    $user = \App\Support\CurrentUser::get();
    if (config('cas.enabled') && filled($user?->cas_username)
        && ! app(\App\Services\StudentAccess::class)->capabilities()['students']
        && \App\Models\Student::where('xgh', $user->cas_username)->exists()) {
        return redirect()->route('students.mine');
    }

    return view('welcome');
});
