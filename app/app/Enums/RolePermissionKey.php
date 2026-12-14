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

    /**
     * What the permission lets a person do, in the words shown when roles are set up.
     */
    public function description(): string
    {
        return match ($this) {
            self::ManagePatients => 'Register patients, update their details and medical history, and set up their portal accounts.',
            self::ManageConsultations => 'Open visits and record complaints, findings, vital signs and test results. Shows safety alerts, matched rules and assistant suggestions.',
            self::SignOffConsultations => 'Record the final decision, then complete, amend and release visits to the patient.',
            self::ViewClinicalContent => 'Read the rule library and reference documents.',
            self::ManageClinicalContent => 'Write and change rules and reference documents, and submit them for review.',
            self::ReviewClinicalContent => 'Approve or return rules and reference documents written by someone else. Also opens the library.',
            self::ManageUsers => 'Add staff accounts, change their role, reset passwords and deactivate accounts.',
            self::ManageFacilities => 'Change the facility\'s name, address and contact details.',
            self::ManageRoles => 'Create roles like this one and choose what each role can do.',
            self::ManageCatalogue => 'Maintain the conditions, symptoms and tests that every facility uses.',
            self::ViewReports => 'See visit, urgency and assistant activity reports.',
            self::ViewAuditLogs => 'See who signed in and what they created or changed.',
            self::ViewPatientPortal => 'For patients: read their own released visit summaries.',
        };
    }

    /**
     * Permissions that this one cannot work without. They are added with it.
     *
     * @return list<self>
     */
    public function requires(): array
    {
        return match ($this) {
            self::ManageConsultations => [self::ManagePatients],
            self::SignOffConsultations => [self::ManageConsultations, self::ManagePatients],
            default => [],
        };
    }

    /**
     * Works only for a person whose account is also marked as a verified clinician.
     */
    public function needsVerifiedClinician(): bool
    {
        return in_array($this, [self::SignOffConsultations, self::ReviewClinicalContent], true);
    }

    /**
     * The chosen permissions with everything they require, in a stable order.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function withRequirements(array $values): array
    {
        $chosen = array_map(self::from(...), $values);

        foreach ($chosen as $permission) {
            array_push($chosen, ...$permission->requires());
        }

        return array_values(array_map(
            fn (self $permission): string => $permission->value,
            array_filter(self::cases(), fn (self $permission): bool => in_array($permission, $chosen, true)),
        ));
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
