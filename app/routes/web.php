<?php

use App\Http\Controllers\DocumentationChatController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\PageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Pages are thin shells. All data comes from the API, where policies apply, so a
| page never receives a record its viewer may not read.
*/

Route::redirect('/', '/dashboard')->name('home');

Route::inertia('login', 'Login')->middleware('guest')->name('login');
Route::inertia('forgot-password', 'auth/ForgotPassword')->middleware('guest')->name('password.request');
Route::get('reset-password/{token}', fn (Request $request, string $token) => Inertia::render('auth/ResetPassword', [
    'token' => $token,
    'email' => (string) $request->query('email', ''),
]))->middleware('guest')->name('password.reset');

Route::get('docs', [DocumentationController::class, 'index'])->name('docs.index');
Route::post('docs/chat', [DocumentationChatController::class, 'store'])->middleware('throttle:docs-chat')->name('docs.chat');

Route::middleware(['auth', 'account.usable'])->group(function (): void {
    Route::get('dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::inertia('account', 'Account')->name('account');

    Route::middleware('can:patients.manage')->controller(PageController::class)->group(function (): void {
        Route::get('patients', 'patients')->name('patients.index');
        Route::get('patients/{patientId}', 'patient')->whereNumber('patientId')->name('patients.show');
    });

    Route::middleware(['can:patients.manage', 'can:consultations.manage'])->controller(PageController::class)->group(function (): void {
        Route::get('patients/{patientId}/consultations/new', 'newConsultation')->whereNumber('patientId')->name('consultations.create');
        Route::get('consultations', 'consultations')->name('consultations.index');
        Route::get('consultations/{consultationId}', 'consultation')->whereNumber('consultationId')->name('consultations.show');
        Route::get('consultations/{consultationId}/review', 'review')->whereNumber('consultationId')->name('consultations.review');
        Route::get('consultations/{consultationId}/summary', 'summary')->whereNumber('consultationId')->name('consultations.summary');
    });

    Route::middleware('can:view-clinical-content')->prefix('content')->name('content.')->controller(PageController::class)->group(function (): void {
        Route::get('rules', 'rules')->name('rules.index');
        Route::get('rules/new', 'newRule')->middleware('can:clinical_content.manage')->name('rules.create');
        Route::get('rules/{ruleId}', 'rule')->whereNumber('ruleId')->name('rules.show');
        Route::get('knowledge', 'knowledge')->name('knowledge.index');
        Route::get('knowledge/{documentId}', 'document')->whereNumber('documentId')->name('knowledge.show');
    });

    Route::middleware('can:users.manage')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('users', 'users')->name('users');
    });
    Route::middleware('can:facilities.manage')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('facilities', 'facilities')->name('facilities');
    });
    Route::middleware('can:catalogue.manage')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('catalogue', 'catalogue')->name('catalogue');
    });
    Route::middleware('can:reports.view')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('reports', 'reports')->name('reports');
    });
    Route::middleware('can:audit_logs.view')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('audit-logs', 'auditLogs')->name('audit-logs');
    });
    Route::middleware('can:roles.manage')->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('roles', 'roles')->name('roles');
    });

    Route::middleware(['role:patient', 'can:patient_portal.view'])->prefix('my-health')->name('portal.')->controller(PageController::class)->group(function (): void {
        Route::get('visits/{consultationId}', 'portalVisit')->whereNumber('consultationId')->name('visits.show');
    });
});
