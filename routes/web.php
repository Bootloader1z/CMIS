<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TasController;
use App\Http\Controllers\AdmittedController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ChatController;

// ---- Public --------------------------------------------------------
Route::get('/', fn() => view('welcome'))->name('landpage');
Route::get('/loginpage',  [AuthController::class, 'loadlogin'])->name('login');
Route::post('/loginpost', [AuthController::class, 'login'])->name('login.submit');
Route::get('/logout',     [AuthController::class, 'logoutx'])->name('logout');

// ---- Authenticated -------------------------------------------------
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard',       [DashboardController::class, 'indexa'])->name('dashboard');
    Route::get('/yearly-data/{year}', [DashboardController::class, 'showYearData'])->name('showYearData');
    Route::post('/get-violations', [DashboardController::class, 'getViolations'])->name('get.today');
    Route::get('/officers/{departmentName}', [DashboardController::class, 'getByDepartmentName']);
    Route::get('/officers',        [DashboardController::class, 'filterOfficer'])->name('officers.index');

    // User data endpoints (UserController)
    Route::get('/data/recent',          [UserController::class, 'getRecentData'])->name('data.recent');
    Route::get('/data/filter',          [UserController::class, 'filterData'])->name('data.filter');
    Route::get('/officers-status',      [UserController::class, 'getOfficersStatus'])->name('officers.status');
    Route::get('/api/recent-activity',  [UserController::class, 'getRecentActivity'])->name('api.recentActivity');
    Route::get('/history',              [UserController::class, 'admitTrail'])->name('history');
    Route::get('/api/notifications',    [UserController::class, 'getNotifications'])->name('notifications');

    // ---- Profile ---------------------------------------------------
    Route::get('users/{id}/profile',                    [ProfileController::class, 'show'])->name('profile');
    Route::get('users/{id}/profile/edit',               [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('users/{id}/profile/update',             [ProfileController::class, 'update'])->name('profile.update');
    Route::get('users/{id}/profile/change_password',    [ProfileController::class, 'changePassword'])->name('profile.change');
    Route::post('users/{id}/profile/update_password',   [ProfileController::class, 'updatePassword'])->name('profile.update_password');
    Route::post('users/{id}/profile/profile.picture.save', [ProfileController::class, 'updatePicture'])->name('profile.picture.upload');

    // ---- User Management -------------------------------------------
    Route::get('/manage-user',              [UserManagementController::class, 'index'])->name('user_management');
    Route::get('/manage-user/add-user',     [UserManagementController::class, 'create'])->name('add.user');
    Route::post('/manage-user/store-user',  [UserManagementController::class, 'store'])->name('store.user');
    Route::delete('/manage-user/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::get('/manage-user/users/{id}/edit',    [ProfileController::class, 'edit'])->name('users.edit');
    Route::get('/manage-user/users/{id}/profile', [ProfileController::class, 'show'])->name('users.profile');

    // ---- TAS / Contested Cases -------------------------------------
    Route::get('/contested/manageTAS',                                  [TasController::class, 'manage'])->name('tas.manage');
    Route::post('/contested/manageTAS/save',                            [TasController::class, 'store'])->name('submitForm.tas');
    Route::get('/contested/viewTAS',                                    [TasController::class, 'view'])->name('tas.view');
    Route::get('/contested/viewTAS/tasfile-{id}/details/view',          [TasController::class, 'details'])->name('fetchingtasfile');
    Route::post('/contested/viewTAS/tasfile/details/save-remarks',      [TasController::class, 'saveRemarks'])->name('save.remarks');
    Route::post('/contested/viewTAS/tasfile-{id}/details/update-status',[TasController::class, 'updateStatus'])->name('update.status');
    Route::post('/contested/viewTAS/tasfile-{id}/details/finish.case',  [TasController::class, 'finishCase'])->name('finish.case');
    Route::get('/contested/edit/view',                                  [TasController::class, 'editIndex'])->name('update.contest.index');
    Route::get('/contested/edit/tasfile-{id}/view/details',             [TasController::class, 'detailsEdit'])->name('fetchingeditfile');
    Route::put('/contested/edit/tasfile-{id}/view/details/update',      [TasController::class, 'update'])->name('violations.updateTas');
    Route::post('/contested/edit/tasfile-{id}/view/details/updateViolation', [TasController::class, 'updateViolation'])->name('edit.updatevio');
    Route::delete('/contested/edit/tasfile-{id}/view/details/deleteViolation', [TasController::class, 'deleteViolation'])->name('edit.viodelete');
    Route::delete('/contested/edit/tasfile-{id}/view/details/remove-attachment', [TasController::class, 'removeAttachment'])->name('tasfile.removeAttachment');
    Route::post('/contested/edit/tasfile/view/details/delete-remark',   [TasController::class, 'deleteRemark'])->name('edit.deleteremarks');
    Route::delete('/contested/edit/tasfile-{id}/view/details/deleteCase', [TasController::class, 'destroy'])->name('violations.delete');
    Route::post('{id}/upload-file-contest',                             [TasController::class, 'uploadFile'])->name('upload.file.contest');
    Route::get('/documents/print/{id}',                                 [TasController::class, 'print'])->name('print.sub');
    Route::get('/contested.cases/reports',                              [TasController::class, 'reports'])->name('filterByMonth');

    // ---- Admitted Cases --------------------------------------------
    Route::get('/admitTAS',                                             [AdmittedController::class, 'view'])->name('admitted.view');
    Route::get('/admitTAS/admit.manageform',                            [AdmittedController::class, 'manage'])->name('admitted.manage');
    Route::post('/admitTAS/admit.manageform',                           [AdmittedController::class, 'store'])->name('admittedsubmit.tas');
    Route::post('/admitTAS/admit-remarks',                              [AdmittedController::class, 'saveRemarks'])->name('admitremark');
    Route::put('/admitTAS/admitted-cases/{id}',                         [AdmittedController::class, 'update'])->name('admitted-cases.update');
    Route::get('/admitTAS/AdmittedEdit',                                [AdmittedController::class, 'editIndex'])->name('edit.admit');
    Route::post('/admitTAS/view-{id}/details/update',                   [AdmittedController::class, 'updateStatus'])->name('updateStatusadmitted');
    Route::post('/admitTAS/view-{id}/details/finish-case',              [AdmittedController::class, 'finishCase'])->name('finishCase_admitted');
    Route::get('/admitTAS/admit/details/{id}',                          [AdmittedController::class, 'details'])->name('fetchingadmitted');
    Route::get('/admitTAS/edit',                                        [AdmittedController::class, 'editIndex'])->name('update.admit.index');
    Route::get('/admitTAS/editview-{id}/details/',                      [AdmittedController::class, 'detailsEdit'])->name('detailsadmittededit');
    Route::put('/admitTAS/editview-{id}/details/update.details',        [AdmittedController::class, 'update'])->name('updatedetailadmitted');
    Route::delete('/admitTAS/editview-{id}/details/deleteViolation',    [AdmittedController::class, 'deleteViolation'])->name('delete_edit_violation_admitted');
    Route::post('/admitTAS/editview/details/delete-remark/',            [AdmittedController::class, 'deleteRemark'])->name('deleteRemark_admitted');
    Route::delete('/admitTAS/editview-{id}/details/delete.violation',   [AdmittedController::class, 'destroy'])->name('delete_admitted_case');
    Route::delete('/admitTAS/edit-{id}/violations/remove-attachment',   [AdmittedController::class, 'removeAttachment'])->name('removeAttachmentadmitted');
    Route::post('{id}/upload-file-admit',                               [AdmittedController::class, 'uploadFile'])->name('upload.file.admit');

    // ---- Archives --------------------------------------------------
    Route::get('/archives/add',                                         [ArchiveController::class, 'manage'])->name('archivesmanage');
    Route::post('/archives/save',                                       [ArchiveController::class, 'store'])->name('archivessubmit');
    Route::get('/archives/view',                                        [ArchiveController::class, 'view'])->name('archivesview');
    Route::get('/archives/view-{id}/details/',                          [ArchiveController::class, 'details'])->name('detailsarchives');
    Route::post('/archives/view/details/save.remarks',                  [ArchiveController::class, 'saveRemarks'])->name('saveRemarksarchives');
    Route::post('/archives/view-{id}/details/finish-case',              [ArchiveController::class, 'finishCase'])->name('finishCase_archives');
    Route::post('/archives/view-{id}/details/update',                   [ArchiveController::class, 'updateStatus'])->name('updateStatusarchives');
    Route::get('/archives/edit',                                        [ArchiveController::class, 'editIndex'])->name('updatearchives');
    Route::get('/archives/editview-{id}/details/',                      [ArchiveController::class, 'detailsEdit'])->name('detailsarchivesedit');
    Route::put('/archives/editview-{id}/details/update.details',        [ArchiveController::class, 'update'])->name('updatedetailarchives');
    Route::delete('/archives/editview-{id}/details/deleteViolation',    [ArchiveController::class, 'deleteViolation'])->name('delete_edit_violation');
    Route::post('/archives/editview/details/delete-remark/',            [ArchiveController::class, 'deleteRemark'])->name('deleteRemark_archives');
    Route::delete('/archives/editview-{id}/details/delete.violation',   [ArchiveController::class, 'destroy'])->name('delete_archives_case');
    Route::delete('/archives/edit-{id}/violations/remove-attachment',   [ArchiveController::class, 'removeAttachment'])->name('removeAttachmentarchives');
    Route::post('/archives/editview-{id}/details/update.violation',     [ArchiveController::class, 'updateViolation'])->name('update_archive_violation');

    // ---- Reference Data (Departments / Officers / Violations) ------
    Route::get('/department/',                          [ReferenceController::class, 'departmentIndex'])->name('see.dep');
    Route::post('/department/save.department',          [ReferenceController::class, 'departmentStore'])->name('save.deps');
    Route::get('/department/edit',                      [ReferenceController::class, 'departmentEdit'])->name('edit.deps');
    Route::put('/department/{id}/update',               [ReferenceController::class, 'departmentUpdate'])->name('deps.update');
    Route::get('/apprehendingofficer',                  [ReferenceController::class, 'officerIndex'])->name('see.offi');
    Route::get('/apprehendingofficer/editofficer',      [ReferenceController::class, 'officerEdit'])->name('edit.offi');
    Route::post('/apprehendingofficer/store.officer',   [ReferenceController::class, 'officerStore'])->name('save.offi');
    Route::put('/apprehendingofficer/officers/{id}',    [ReferenceController::class, 'officerUpdate'])->name('officers.update');
    Route::get('officer/details/{id}',                  [ReferenceController::class, 'officerDetails'])->name('fetchingofficer');
    Route::get('/violation',                            [ReferenceController::class, 'violationIndex'])->name('see.vio');
    Route::post('/violation/save.violation',            [ReferenceController::class, 'violationStore'])->name('add.violation');
    Route::get('/edit/violation',                       [ReferenceController::class, 'violationEdit'])->name('edit.vio');
    Route::put('/edit/{id}/violation',                  [ReferenceController::class, 'violationUpdate'])->name('edit.violation');
    Route::get('edit/violation/details/{id}',           [ReferenceController::class, 'violationDetails'])->name('fetchingviolation');

    // ---- Analytics -------------------------------------------------
    Route::get('/analytics',                    [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/getChartData',                 [AnalyticsController::class, 'getChartData']);
    Route::get('/monthly-type-of-vehicle',      [AnalyticsController::class, 'monthlyVehicleType'])->name('sakotse');
    Route::get('/api/date-received-data',       [AnalyticsController::class, 'dateReceivedData'])->name('bilangngmgakaso');
    Route::get('/api/pie-chart-data',           [AnalyticsController::class, 'pieChartData'])->name('piechartngContested');
    Route::get('/api/violation-rankings',       [AnalyticsController::class, 'violationRankings']);

    // ---- Chat ------------------------------------------------------
    Route::get('/chat/{userId?}',       [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send',           [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/messages/{userId}', [ChatController::class, 'messages'])->name('chat.messages');
});
