<?php

use App\Http\Controllers\DocumentationChatController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
| Pages are thin shells. All data comes from the API, where policies apply, so a
| page never receives a record its viewer may not read.
*/

Route::redirect('/', '/dashboard')->name('home');

Route::inertia('login', 'Login')->middleware('guest')->name('login');

Route::get('docs', [DocumentationController::class, 'index'])->name('docs.index');
Route::post('docs/chat', [DocumentationChatController::class, 'store'])->middleware('throttle:docs-chat')->name('docs.chat');

Route::middleware(['auth', 'account.usable'])->group(function (): void {
    Route::get('dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::inertia('account', 'Account')->name('account');

    Route::middleware('role:healthcare_staff')->controller(PageController::class)->group(function (): void {
        Route::get('patients', 'patients')->name('patients.index');
        Route::get('patients/{patientId}', 'patient')->whereNumber('patientId')->name('patients.show');
        Route::get('patients/{patientId}/consultations/new', 'newConsultation')->whereNumber('patientId')->name('consultations.create');
        Route::get('consultations', 'consultations')->name('consultations.index');
        Route::get('consultations/{consultationId}', 'consultation')->whereNumber('consultationId')->name('consultations.show');
        Route::get('consultations/{consultationId}/review', 'review')->whereNumber('consultationId')->name('consultations.review');
        Route::get('consultations/{consultationId}/summary', 'summary')->whereNumber('consultationId')->name('consultations.summary');
    });

    Route::middleware(['role:healthcare_staff,administrator', 'can:view-clinical-content'])->prefix('content')->name('content.')->controller(PageController::class)->group(function (): void {
        Route::get('rules', 'rules')->name('rules.index');
        Route::get('rules/new', 'newRule')->middleware('can:administer')->name('rules.create');
        Route::get('rules/{ruleId}', 'rule')->whereNumber('ruleId')->name('rules.show');
        Route::get('knowledge', 'knowledge')->name('knowledge.index');
        Route::get('knowledge/{documentId}', 'document')->whereNumber('documentId')->name('knowledge.show');
    });

    Route::middleware(['role:administrator', 'can:administer'])->prefix('admin')->name('admin.')->controller(PageController::class)->group(function (): void {
        Route::get('users', 'users')->name('users');
        Route::get('facilities', 'facilities')->name('facilities');
        Route::get('catalogue', 'catalogue')->name('catalogue');
        Route::get('reports', 'reports')->name('reports');
        Route::get('audit-logs', 'auditLogs')->name('audit-logs');
    });

    Route::middleware('role:patient')->prefix('my-health')->name('portal.')->controller(PageController::class)->group(function (): void {
        Route::get('visits/{consultationId}', 'portalVisit')->whereNumber('consultationId')->name('visits.show');
    });
});
