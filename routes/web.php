<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\MeasurementManagementController;
use App\Http\Controllers\PointManagementController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectManagementController;
use App\Http\Controllers\RegistrationRequestController;
use App\Http\Middleware\EnsureAdminPermissions;
use App\Http\Middleware\EnsureMeasurementExportPermission;
use App\Http\Middleware\EnsureMeasurementManagementPermission;
use App\Http\Middleware\EnsureProjectManagementPermission;
use App\Http\Middleware\EnsureProjectMember;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegistrationRequestController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationRequestController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('home');

    // '/projects/create' must be registered before '/projects/{project}' to avoid conflicts with the {project} wildcard
    Route::middleware(EnsureProjectManagementPermission::class)->group(function () {
        Route::get('/projects/create', [ProjectManagementController::class, 'create'])->name('project.create');
        Route::post('/projects', [ProjectManagementController::class, 'store'])->name('project.store');
    });

    Route::middleware(EnsureProjectMember::class)->group(function () {
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('project');
        Route::get('/projects/{project}/displacements', [ProjectController::class, 'displacementsForPair'])->name('project.displacements');
        Route::post('projects/{project}/favorite', [ProjectController::class, 'toggleFavorite'])->name('project.toggleFavorite');
        Route::get('/projects/{project}/image', [ProjectController::class, 'image'])->name('project.image');
        Route::post('/projects/{project}/measurements/{measurement}/comments', [CommentController::class, 'store'])
            ->scopeBindings()
            ->name('project.measurements.comments.store');
        Route::put('/projects/{project}/measurements/{measurement}/comments/{comment}', [CommentController::class, 'update'])
            ->scopeBindings()
            ->name('project.measurements.comments.update');
        Route::delete('/projects/{project}/measurements/{measurement}/comments/{comment}', [CommentController::class, 'delete'])
            ->scopeBindings()
            ->name('project.measurements.comments.destroy');

        Route::middleware(EnsureProjectManagementPermission::class)->group(function () {
            Route::get('/projects/{project}/edit', [ProjectManagementController::class, 'edit'])->name('project.edit');
            Route::put('/projects/{project}', [ProjectManagementController::class, 'update'])->name('project.update');
            Route::delete('/projects/{project}', [ProjectManagementController::class, 'delete'])->name('project.destroy');
        });

        Route::middleware(EnsureMeasurementManagementPermission::class)->group(function () {
            Route::get('/projects/{project}/measurements/manage', [MeasurementManagementController::class, 'manage'])->name('project.measurements.manage');
            Route::post('/projects/{project}/measurements', [MeasurementManagementController::class, 'store'])->name('project.measurements.store');
            Route::get('/projects/{project}/measurements/{measurement}/manage', [MeasurementManagementController::class, 'edit'])
                ->scopeBindings()
                ->name('project.measurements.edit');
            Route::put('/projects/{project}/measurements/{measurement}', [MeasurementManagementController::class, 'sync'])
                ->scopeBindings()
                ->name('project.measurements.sync');
            Route::get('/projects/{project}/measurements/{measurement}/points/{point}/addition', [MeasurementManagementController::class, 'editAddition'])
                ->scopeBindings()
                ->name('project.measurements.points.addition.edit');
            Route::put('/projects/{project}/measurements/{measurement}/points/{point}/addition', [MeasurementManagementController::class, 'updateAddition'])
                ->scopeBindings()
                ->name('project.measurements.points.addition.update');
            Route::delete('/projects/{project}/measurements/{measurement}', [MeasurementManagementController::class, 'destroy'])
                ->scopeBindings()
                ->name('project.measurements.destroy');
        });

        Route::middleware(EnsureAdminPermissions::class)->group(function () {
            Route::get('/projects/{project}/points/manage', [PointManagementController::class, 'manage'])->name('project.points.manage');
            Route::put('/projects/{project}/points/{point}', [PointManagementController::class, 'update'])
                ->scopeBindings()
                ->name('project.points.update');
            Route::delete('/projects/{project}/points/{point}', [PointManagementController::class, 'destroy'])
                ->scopeBindings()
                ->name('project.points.destroy');
        });

    });

    Route::middleware(EnsureAdminPermissions::class)->group(function () {
        Route::post('/projections', [PointManagementController::class, 'storeProjection'])->name('projections.store');
        Route::put('/projections/{projection}', [PointManagementController::class, 'updateProjection'])->name('projections.update');
        Route::delete('/projections/{projection}', [PointManagementController::class, 'destroyProjection'])->name('projections.destroy');
        Route::get('/admin', [AdminController::class, 'index'])->name('admin');
        Route::get('/projects/{project}/measurements/import', [AdminController::class, 'createMeasurementImport'])->name('project.measurements.import.create');
        Route::post('/projects/{project}/measurements/import', [AdminController::class, 'storeMeasurementImport'])->name('project.measurements.import.store');
        Route::post('/admin/registration-requests/{registrationRequest}', [AdminController::class, 'approve'])->name('admin.registration-requests.approve');
        Route::delete('/admin/registration-requests/{registrationRequest}', [AdminController::class, 'reject'])->name('admin.registration-requests.reject');
    });

    Route::middleware([EnsureProjectMember::class, EnsureMeasurementExportPermission::class])->group(function () {
        Route::get('/projects/{project}/measurements/export', [AdminController::class, 'createMeasurementExport'])->name('project.measurements.export.create');
        // Scoped bindings are used here to ensure that the {measurement} belongs to the {project} in the route.
        Route::get('/projects/{project}/measurements/{measurement}/export', [AdminController::class, 'downloadMeasurementExport'])->scopeBindings()->name('project.measurements.export.download');
    });
});
