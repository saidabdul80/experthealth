<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClinicalDiagnosisController;
use App\Http\Controllers\Api\ConsultationAmendmentController;
use App\Http\Controllers\Api\ConsultationAssessmentController;
use App\Http\Controllers\Api\ConsultationCompletionController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\ConsultationInvestigationController;
use App\Http\Controllers\Api\ConsultationMessageController;
use App\Http\Controllers\Api\ConsultationReleaseController;
use App\Http\Controllers\Api\ConsultationSymptomController;
use App\Http\Controllers\Api\ConsultationVitalsController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PatientConsultationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PatientMedicalHistoryController;
use App\Http\Controllers\Api\PatientPortalAccountController;
use App\Http\Controllers\Api\Portal\PortalController;
use App\Http\Controllers\Api\ReferenceDataController;
use App\Http\Controllers\Api\StaffDashboardController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::middleware('throttle:password-reset')->controller(PasswordResetController::class)->group(function (): void {
        Route::post('forgot-password', 'store')->name('password.email');
        Route::post('reset-password', 'update')->name('password.store');
    });

    Route::middleware(['auth:sanctum', 'account.usable'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::put('me/password', [AuthController::class, 'updatePassword'])->middleware('throttle:login')->name('password.update');

        Route::middleware('can:patients.manage')->group(function (): void {
            Route::apiResource('patients', PatientController::class);
            Route::apiResource('patients.medical-histories', PatientMedicalHistoryController::class)
                ->except('show')
                ->scoped();
            Route::post('patients/{patient}/portal-account', [PatientPortalAccountController::class, 'store'])->name('patients.portal-account.store');
            Route::get('patients/{patient}/consultations', [PatientConsultationController::class, 'index'])->name('patients.consultations.index');
        });

        Route::middleware('can:consultations.manage')->group(function (): void {
            Route::get('dashboard', StaffDashboardController::class)->name('dashboard');
        });

        Route::middleware('can:consultations.manage')->group(function (): void {
            Route::apiResource('consultations', ConsultationController::class)->only(['index', 'show', 'update']);
            Route::prefix('consultations/{consultation}')->name('consultations.')->group(function (): void {
                Route::post('vitals', [ConsultationVitalsController::class, 'store'])->name('vitals.store');
                Route::put('symptoms', [ConsultationSymptomController::class, 'update'])->name('symptoms.update');
                Route::post('investigations', [ConsultationInvestigationController::class, 'store'])->name('investigations.store');
                Route::patch('investigations/{investigation}', [ConsultationInvestigationController::class, 'update'])->scopeBindings()->name('investigations.update');
                Route::get('messages', [ConsultationMessageController::class, 'index'])->name('messages.index');
                Route::post('messages', [ConsultationMessageController::class, 'store'])->middleware('throttle:ai')->name('messages.store');
                Route::post('assessments', [ConsultationAssessmentController::class, 'store'])->middleware('throttle:ai')->name('assessments.store');
                Route::post('clinical-diagnoses', [ClinicalDiagnosisController::class, 'store'])->name('clinical-diagnoses.store');
                Route::post('complete', [ConsultationCompletionController::class, 'store'])->name('complete');
                Route::post('release', [ConsultationReleaseController::class, 'store'])->name('release');
                Route::post('amendments', [ConsultationAmendmentController::class, 'store'])->name('amendments.store');
            });
        });

        Route::middleware('can:consultations.manage')->group(function (): void {
            Route::get('reference-data', ReferenceDataController::class)->name('reference-data');
        });

        Route::middleware(['can:patients.manage', 'can:consultations.manage'])->group(function (): void {
            Route::post('patients/{patient}/consultations', [PatientConsultationController::class, 'store'])->name('patients.consultations.store');
        });

        Route::middleware('can:view-clinical-content')->group(function (): void {
            Route::prefix('admin')->name('admin.')->group(function (): void {
                Route::get('rules/fields', [Admin\RuleTestController::class, 'fields'])->name('rules.fields');
                Route::post('rules/test', [Admin\RuleTestController::class, 'store'])->name('rules.test');
                Route::apiResource('rules', Admin\RuleController::class);
                Route::controller(Admin\RuleWorkflowController::class)->prefix('rules/{rule}')->name('rules.')->group(function (): void {
                    Route::post('submit', 'submit')->name('submit');
                    Route::post('review', 'review')->name('review');
                    Route::post('activate', 'activate')->name('activate');
                    Route::post('deactivate', 'deactivate')->name('deactivate');
                    Route::post('versions', 'newVersion')->name('versions.store');
                });

                Route::apiResource('knowledge-documents', Admin\KnowledgeDocumentController::class)
                    ->parameters(['knowledge-documents' => 'document']);
                Route::controller(Admin\KnowledgeWorkflowController::class)->prefix('knowledge-documents/{document}')->name('knowledge-documents.')->group(function (): void {
                    Route::post('submit', 'submit')->name('submit');
                    Route::post('review', 'review')->name('review');
                    Route::post('publish', 'publish')->name('publish');
                    Route::post('archive', 'archive')->name('archive');
                });
            });
        });

        Route::middleware('can:users.manage')->prefix('admin')->name('admin.')->group(function (): void {
            Route::apiResource('users', Admin\UserController::class);
            Route::post('users/{user}/password', [Admin\UserController::class, 'resetPassword'])->name('users.password.reset');
        });
        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::get('facilities', [Admin\FacilityController::class, 'index'])
                ->middleware('can:view-managed-facilities')->name('facilities.index');
            Route::middleware('can:facilities.manage')->group(function (): void {
                Route::apiResource('facilities', Admin\FacilityController::class)->except('index');
            });
        });

        Route::middleware('can:catalogue.manage')->prefix('admin')->name('admin.')->group(function (): void {
            Route::apiResource('diseases', Admin\DiseaseController::class);
            Route::apiResource('symptoms', Admin\SymptomController::class);
            Route::apiResource('investigations', Admin\InvestigationController::class);
        });

        Route::middleware('can:reports.view')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('reports', Admin\ReportController::class)->name('reports');
        });
        Route::middleware('can:audit_logs.view')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit-logs');
        });

        Route::middleware('can:roles.manage')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('roles', [Admin\RolePermissionController::class, 'index'])->name('roles.index');
            Route::post('roles', [Admin\RolePermissionController::class, 'store'])->name('roles.store');
            Route::put('roles/{role}', [Admin\RolePermissionController::class, 'update'])->name('roles.update');
            Route::delete('roles/{role}', [Admin\RolePermissionController::class, 'destroy'])->name('roles.destroy');
        });

        Route::middleware(['role:patient', 'can:patient_portal.view'])->prefix('patient')->name('patient.')->group(function (): void {
            Route::get('me', [PortalController::class, 'me'])->name('me');
            Route::get('consultations', [PortalController::class, 'index'])->name('consultations.index');
            Route::get('consultations/{consultation}', [PortalController::class, 'show'])->name('consultations.show');
        });
    });
});
