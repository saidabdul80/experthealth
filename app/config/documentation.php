<?php

return [
    'chat' => [
        'enabled' => (bool) env('DOCS_CHAT_ENABLED', true),
        'message_characters' => 1200,
        'history_messages' => 8,
        'reply_characters' => 3000,
        'requests_per_minute' => (int) env('DOCS_CHAT_REQUESTS_PER_MINUTE', 6),
        'requests_per_day' => (int) env('DOCS_CHAT_REQUESTS_PER_DAY', 30),
        'total_requests_per_day' => (int) env('DOCS_CHAT_TOTAL_REQUESTS_PER_DAY', 300),
    ],

    'questions' => [
        'How do I start a consultation?',
        'Who can complete and release a visit?',
        'Why can’t I see a patient’s summary?',
    ],

    'sections' => [
        [
            'id' => 'getting-started',
            'title' => 'Getting started',
            'audience' => 'Everyone',
            'summary' => 'Sign in, find your way around, and understand what ExpertHealth does.',
            'paragraphs' => [
                'ExpertHealth is an academic clinical decision support prototype for clinics in Kebbi State, Nigeria. It brings together patient records, safety checks, clinical rules, a reference library and the Intelligent Health Expert. It is not a validated medical device. Use synthetic data only.',
                'This user guide is public. The guide assistant explains how to use the system; it cannot open records, change an account or provide medical advice. The Intelligent Health Expert inside a consultation is a separate tool for authorised healthcare staff.',
            ],
            'steps' => [
                'Ask your administrator for a staff account, or ask your clinic for a patient portal account. There is no public self-registration.',
                'Choose Sign in and enter the email and password you were given. New or reset accounts must change their temporary password on the Account page before continuing.',
                'Use the navigation menu to open the pages available to your role. On smaller screens, use the menu button at the top. Your name opens Account, where you can change your password.',
                'Sign out when you finish, especially on a shared computer. If you forget your password or your account is inactive, contact your administrator or clinic; there is no email password recovery flow.',
            ],
        ],
        [
            'id' => 'roles-and-access',
            'title' => 'Roles and access',
            'audience' => 'Everyone',
            'summary' => 'Understand which pages and actions each account can use.',
            'paragraphs' => [
                'Access depends on your role, active status, facility and clinical sign-off permission. A missing menu item may mean your account does not have access. The guide assistant cannot grant permissions.',
            ],
            'steps' => [
                'Super administrators manage every facility, all users, Catalogue, Rules, Knowledge base, aggregate Reports, the Audit log and role permissions. They cannot open patient records through their administrator account.',
                'Facility administrators are assigned to one facility. They can create roles for users at that facility. Those roles and their users remain limited to the assigned facility, even when permissions are changed.',
                'Healthcare staff register patients, record consultations, findings, vital signs and investigations, and use the Intelligent Health Expert. Staff can access only patients and visits belonging to their own facility.',
                'Staff with clinical sign-off permission can also save the final clinical decision, complete and amend consultations, release summaries to patients, and review clinical content. An active account and a facility are required for clinical sign-off.',
                'Patients have a read-only My health area. They can read and print their own released visit summaries. They cannot edit clinical records or open another patient’s visits.',
            ],
        ],
        [
            'id' => 'patient-records',
            'title' => 'Registering and finding patients',
            'audience' => 'Healthcare staff',
            'summary' => 'Create a patient record at your facility and keep their history up to date.',
            'paragraphs' => [
                'Patients are registered at one facility. The Patients list shows only records available to your facility. Check for an existing record before registering someone again.',
            ],
            'steps' => [
                'Open Patients and use the search to find an existing patient, or open the patient registration form and enter synthetic patient details.',
                'Choose Register patient. Open the patient’s record to see their details and visits, and use the edit form when details need correcting.',
                'Record medical history, allergies and medicines in the patient history area. These entries carry across visits, while each consultation keeps its own complaint and findings.',
                'Start a new consultation from the patient’s record. To give the patient read-only access, use Create portal account in their record and pass the temporary credentials to them securely.',
            ],
        ],
        [
            'id' => 'consultations',
            'title' => 'Recording a consultation',
            'audience' => 'Healthcare staff',
            'summary' => 'Record the complaint, symptoms, observations and test results before reviewing the evidence.',
            'paragraphs' => [
                'Each visit has its own findings, conversation and decision. Record facts in the appropriate fields: mentioning a finding only in chat does not save it as a symptom, vital sign or investigation result.',
            ],
            'steps' => [
                'Choose New consultation for the patient. Record the presenting complaint and any available history, examination, symptoms and vital signs, then save.',
                'In the consultation workspace, update notes and choose Save notes. Record whether symptoms are present or absent, add duration or severity when known, and choose Save symptoms. An unrecorded finding remains unknown.',
                'Enter measured vital signs and choose Save reading. Each save adds a reading and keeps earlier ones. Leave measures you did not take blank; blood pressure needs both values.',
                'Add investigations and record their status and result. Use positive or negative for rapid tests, or a number for measured values. Save each result so the rule engine can use it.',
                'Review safety alerts and rule matches after saving. Fixed safety checks and clinical rules run independently of the AI. No alert does not mean there is no risk.',
            ],
        ],
        [
            'id' => 'evidence-and-ai',
            'title' => 'Understanding rules and AI suggestions',
            'audience' => 'Healthcare staff',
            'summary' => 'Read the evidence and use the Intelligent Health Expert during a visit.',
            'paragraphs' => [
                'Safety checks and clinical rules run first. A matched rule has all its conditions satisfied. A possible rule has missing information and no known contradiction. Open a rule to inspect the supporting, contradicting and missing evidence.',
                'Demo rules are illustrative and have not been clinically reviewed. They can match only while demo rules are enabled. A rule match or an AI suggestion is not a diagnosis.',
            ],
            'steps' => [
                'Use the Intelligent Health Expert chat within the consultation to ask about the recorded findings or the next step in the visit. Keep names, contact details and other identifiers out of messages and clinical notes.',
                'Read the reply alongside the assessment and any reference sources. Check that suggested considerations fit the actual record. Computer-generated suggestions use a dashed outline until a clinician signs a decision.',
                'Save newly learned facts in the consultation fields and ask again when relevant findings change. The AI cannot replace missing observations or tests.',
                'If the assistant is disabled, unavailable, over its usage limit or unable to produce a checked answer, continue with recorded findings, safety checks and rule results. Ask your administrator about availability.',
                'A qualified clinician must review suggestions and make the final decision. The assistant does not prescribe doses or provide a reliable numeric confidence score.',
            ],
        ],
        [
            'id' => 'decisions-and-release',
            'title' => 'Completing and releasing a visit',
            'audience' => 'Staff with sign-off',
            'summary' => 'Save your decision, complete the consultation and choose what the patient can see.',
            'paragraphs' => [
                'Saving a decision, completing a consultation and releasing it to the patient are separate actions. Only authorised staff with clinical sign-off permission can perform them.',
            ],
            'steps' => [
                'Open the consultation review page. Check the findings, alerts, rules and AI assessment, then record your Clinical decision and how you used the suggestion.',
                'Enter your diagnosis wording, clinical reasoning, management plan and patient-facing summary and advice as appropriate. Choose Save decision. Clinical reasoning and the internal management plan are not shown in the patient portal.',
                'Choose Complete consultation after saving the decision. Completed consultations are read-only through the normal editing controls.',
                'To correct a completed decision, choose Amend and record the amendment and its reason. The earlier decision is kept. An amendment withdraws the patient’s access to that visit until it is released again.',
                'Ensure written patient advice is present, then choose Release to patient and confirm. Completion alone does not make a visit visible in the portal. After an amendment, check the summary and release it again.',
            ],
        ],
        [
            'id' => 'patient-portal',
            'title' => 'Using the patient portal',
            'audience' => 'Patients',
            'summary' => 'Read your released visit summaries and get help with your account.',
            'paragraphs' => [
                'Your clinic creates and links your portal account from your patient record. An administrator-created staff account is not a patient portal account.',
            ],
            'steps' => [
                'Sign in using the email and temporary password your clinic gave you, then change the temporary password when asked.',
                'Open My health to see Your visits. Only consultations that your clinician has released appear here.',
                'Open a visit to read its released summary and written advice. Use the print action to print the summary.',
                'If a visit is missing, it may not have been released yet or may have been withdrawn for an amendment. Ask your clinic. If your personal details are wrong or you cannot sign in, ask the clinic to correct them or reset your account.',
            ],
        ],
        [
            'id' => 'administration',
            'title' => 'Managing accounts and facilities',
            'audience' => 'Super administrators and facility administrators',
            'summary' => 'Set up facilities, grant appropriate access and review aggregate activity.',
            'paragraphs' => [
                'Administration pages manage the system without exposing individual clinical records. Accounts and facilities are deactivated rather than deleted so existing records keep their authors and facility links.',
            ],
            'steps' => [
                'Super administrators can create and update facilities. Facility administrators can update only their assigned facility. Staff and patients belong to one facility.',
                'Open Users to add staff, assign a facility and set active status. Only super administrators can create system administrator accounts. Facility administrators can add and manage users at their own facility only. Grant clinical sign-off only to qualified, authorised clinicians.',
                'Open Roles & permissions to create roles and choose what they can do. Facility administrators can create roles for their facility; users assigned those roles remain scoped to that facility. Super administrators can create roles for any facility or all facilities. Super administrator access is fixed.',
                'Pass a new or reset temporary password to its recipient securely. They must change it after signing in. Patient portal accounts are created by clinic staff from the patient record.',
                'Use Catalogue to manage symptoms, diseases and investigations. Codes are permanent once created. Deactivating entries removes them from new consultations while preserving old records.',
                'Super administrators use Reports for totals and the Audit log for who did what and when. Audit entries contain identifiers and field names rather than clinical text. Reports are aggregate data; small groups can still identify people, so handle them carefully.',
            ],
        ],
        [
            'id' => 'clinical-content',
            'title' => 'Reviewing rules and reference documents',
            'audience' => 'Administrators and reviewers',
            'summary' => 'Move clinical content through review before using it in consultations.',
            'paragraphs' => [
                'Rules define conditions and evidence. The Knowledge base contains reference documents that the Intelligent Health Expert can retrieve. Only published reference documents are searched for answers.',
            ],
            'steps' => [
                'Administrators create a draft rule in Rules with its conditions, source, category and intended outcome. Use the rule tester to inspect how it behaves against entered facts.',
                'Submit a rule for review. An authorised clinical reviewer other than the author must review it. Approval and activation are separate steps; a draft or approved-but-inactive rule does not run in normal consultations.',
                'In Knowledge base, paste reference text or upload a .txt or .md file of up to 1 MB. Check that you have permission to reuse the text. New documents start as drafts.',
                'Submit documents for clinical review and publish approved versions before relying on them in AI answers. Changes require the relevant review workflow again. Demo content is illustrative, even when it includes a synthetic review record.',
            ],
        ],
        [
            'id' => 'privacy-and-help',
            'title' => 'Privacy and common questions',
            'audience' => 'Everyone',
            'summary' => 'Understand what is shared and resolve common access or connection problems.',
            'paragraphs' => [
                'Use synthetic data throughout this academic prototype. Identifying patient fields are excluded from clinical AI context and free text is screened, but screening is imperfect: do not type real identifiers into notes or messages.',
                'The public guide chat sends your question, recent conversation turns and this guide to an external AI service. It cannot read patient records or account details. The application does not save guide chat transcripts; the provider may retain request data under its own policies. Clear chat removes the current conversation from this page.',
            ],
            'steps' => [
                'Can’t sign in? Check your email and password, and ask your administrator or clinic whether the account is active. Change a temporary password on Account before opening other application pages.',
                'Can’t see a page or patient? Check your role, facility and sign-off permission with your administrator. A hidden record and a missing record may show the same message.',
                'Can’t see a completed visit in the portal? Ask the clinic whether the visit has been released and includes written patient advice. Amendments require release again.',
                'Session expired? Reload and sign in again if needed. Too many requests? Wait before retrying. Connection error? Check your connection and retry after it recovers.',
                'Guide chat unavailable? Read or search the guide, and try again later. The public guide remains readable even when AI help is disabled or unconfigured.',
            ],
        ],
    ],
];
