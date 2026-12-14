<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Role Templates
    |--------------------------------------------------------------------------
    |
    | Starting points offered when a role is created. Each one only fills in the
    | form: the person creating the role can rename it and change everything.
    | A template is offered only when its creator may grant all its permissions.
    |
    */

    'templates' => [
        [
            'name' => 'Nurse',
            'description' => 'Registers patients and records complaints, findings, vital signs and test results. Cannot complete or release visits.',
            'permissions' => ['patients.manage', 'consultations.manage'],
        ],
        [
            'name' => 'Clinician',
            'description' => 'Everything a nurse does, plus recording the final decision and completing, amending and releasing visits.',
            'permissions' => ['patients.manage', 'consultations.manage', 'consultations.sign_off'],
        ],
        [
            'name' => 'Records officer',
            'description' => 'Registers patients and keeps their details and portal accounts up to date. Cannot open visits.',
            'permissions' => ['patients.manage'],
        ],
        [
            'name' => 'Clinic manager',
            'description' => 'Runs the facility: staff accounts, roles, facility details, reports and the audit log. Cannot open patient records.',
            'permissions' => ['users.manage', 'facilities.manage', 'roles.manage', 'reports.view', 'audit_logs.view'],
        ],
        [
            'name' => 'Content reviewer',
            'description' => 'Reads the rule library and reference documents and approves content written by others.',
            'permissions' => ['clinical_content.view', 'clinical_content.review'],
        ],
    ],

];
