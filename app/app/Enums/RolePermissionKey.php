<?php

namespace App\Enums;

enum RolePermissionKey: string
{
    case ManagePatients = 'patients.manage';
    case ManageConsultations = 'consultations.manage';
    case SignOffConsultations = 'consultations.sign_off';
    case ViewClinicalContent = 'clinical_content.view';
    case ManageClinicalContent = 'clinical_content.manage';
    case ReviewClinicalContent = 'clinical_content.review';
    case ManageUsers = 'users.manage';
    case ManageFacilities = 'facilities.manage';
    case ManageRoles = 'roles.manage';
    case ManageCatalogue = 'catalogue.manage';
    case ViewReports = 'reports.view';
    case ViewAuditLogs = 'audit_logs.view';
    case ViewPatientPortal = 'patient_portal.view';

    public function label(): string
    {
        return match ($this) {
            self::ManagePatients => 'Manage patient records',
            self::ManageConsultations => 'Manage consultations',
            self::SignOffConsultations => 'Complete and release consultations',
            self::ViewClinicalContent => 'View clinical rules and knowledge',
            self::ManageClinicalContent => 'Create and edit clinical content',
            self::ReviewClinicalContent => 'Review and approve clinical content',
            self::ManageUsers => 'Manage users',
            self::ManageFacilities => 'Manage facility details',
            self::ManageRoles => 'Create and manage roles',
            self::ManageCatalogue => 'Manage clinical catalogue',
            self::ViewReports => 'View reports',
            self::ViewAuditLogs => 'View audit logs',
            self::ViewPatientPortal => 'View released patient summaries',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ManagePatients, self::ManageConsultations, self::SignOffConsultations => 'Clinical work',
            self::ViewClinicalContent, self::ManageClinicalContent, self::ReviewClinicalContent => 'Clinical content',
            self::ManageUsers, self::ManageFacilities, self::ManageRoles => 'Facility administration',
            self::ManageCatalogue, self::ViewReports, self::ViewAuditLogs => 'System administration',
            self::ViewPatientPortal => 'Patient portal',
        };
    }

    public function facilityAssignable(): bool
    {
        return in_array($this, [
            self::ManagePatients,
            self::ManageConsultations,
            self::SignOffConsultations,
            self::ManageUsers,
            self::ManageFacilities,
            self::ManageRoles,
            self::ViewReports,
            self::ViewAuditLogs,
        ], true);
    }
}
