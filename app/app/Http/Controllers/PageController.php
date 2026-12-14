<?php

namespace App\Http\Controllers;

use App\Enums\RolePermissionKey;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders page shells. Identifiers are passed through untouched and resolved by
 * the API, which applies the policies.
 */
class PageController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $user = $request->user();

        $page = match (true) {
            $user->isAdministrator() => 'admin/Dashboard',
            $user->isPatient() && $user->hasPermission(RolePermissionKey::ViewPatientPortal) => 'portal/Home',
            $user->isPatient() => 'admin/FacilityDashboard',
            $user->hasPermission(RolePermissionKey::ManageConsultations) => 'staff/Dashboard',
            default => 'admin/FacilityDashboard',
        };

        return Inertia::render($page);
    }

    public function patients(): Response
    {
        return Inertia::render('patients/Index');
    }

    public function patient(int $patientId): Response
    {
        return Inertia::render('patients/Show', ['patientId' => $patientId]);
    }

    public function newConsultation(int $patientId): Response
    {
        return Inertia::render('consultations/Create', ['patientId' => $patientId]);
    }

    public function consultations(): Response
    {
        return Inertia::render('consultations/Index');
    }

    public function consultation(int $consultationId): Response
    {
        return Inertia::render('consultations/Workspace', ['consultationId' => $consultationId]);
    }

    public function review(int $consultationId): Response
    {
        return Inertia::render('consultations/Review', ['consultationId' => $consultationId]);
    }

    public function summary(int $consultationId): Response
    {
        return Inertia::render('consultations/Summary', ['consultationId' => $consultationId]);
    }

    public function rules(): Response
    {
        return Inertia::render('content/Rules');
    }

    public function newRule(): Response
    {
        return Inertia::render('content/RuleEditor', ['ruleId' => null]);
    }

    public function rule(int $ruleId): Response
    {
        return Inertia::render('content/RuleEditor', ['ruleId' => $ruleId]);
    }

    public function knowledge(): Response
    {
        return Inertia::render('content/Knowledge');
    }

    public function document(int $documentId): Response
    {
        return Inertia::render('content/KnowledgeDocument', ['documentId' => $documentId]);
    }

    public function users(): Response
    {
        return Inertia::render('admin/Users');
    }

    public function facilities(): Response
    {
        return Inertia::render('admin/Facilities');
    }

    public function catalogue(): Response
    {
        return Inertia::render('admin/Catalogue');
    }

    public function reports(): Response
    {
        return Inertia::render('admin/Reports');
    }

    public function auditLogs(): Response
    {
        return Inertia::render('admin/AuditLogs');
    }

    public function roles(): Response
    {
        return Inertia::render('admin/Roles');
    }

    public function portalVisit(int $consultationId): Response
    {
        return Inertia::render('portal/Visit', ['consultationId' => $consultationId]);
    }
}
