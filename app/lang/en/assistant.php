<?php

return [

    'withheld' => [
        'assessment' => ':count suggestion(s) containing medicine dosing were withheld. This tool does not prescribe.',
    ],

    'actions' => [
        'none' => ['label' => 'No step', 'location' => ''],
        'record_vitals' => ['label' => 'Record vital signs', 'location' => 'Vital signs at the top of the page, Record'],
        'edit_symptoms' => ['label' => 'Edit symptoms', 'location' => 'Symptoms, Edit (listed symptoms with duration and severity)'],
        'edit_notes' => ['label' => 'Edit complaint and notes', 'location' => 'Complaint, Edit (free text: complaint, history and examination findings)'],
        'add_investigation' => ['label' => 'Add investigation', 'location' => 'Investigations, Add (request a test or enter a result)'],
        'request_review' => ['label' => 'Request review', 'location' => 'Button at the top right'],
        'clinical_review' => ['label' => 'Clinical review', 'location' => 'Button at the top right (record the decision and complete the consultation)'],
    ],

    'stream_failed' => 'The request failed. Your data is saved. Try again.',

    'failures' => [
        'disabled' => 'The :name is switched off. Rule results and manual review are still available.',
        'not_configured' => 'The :name is not configured yet. Rule results and manual review are still available.',
        'timeout' => 'The :name took too long to answer. Your data is saved. Try again or continue with rule results.',
        'connection' => 'The :name could not be reached. Your data is saved. Try again or continue with rule results.',
        'rate_limited' => 'The :name is busy. Wait a moment and try again, or continue with rule results.',
        'quota_exhausted' => 'The :name service has no remaining credit. Tell your administrator. Rule results are still available.',
        'token_budget' => 'You have reached the daily :name limit. Rule results and manual review are still available.',
        'authentication' => 'The :name service rejected the request. Tell your administrator. Rule results are still available.',
        'provider_error' => 'The :name service reported an error. Your data is saved. Try again or continue with rule results.',
        'refused' => 'The :name declined to answer this request. Continue with rule results and manual review.',
        'incomplete' => 'The answer was cut short and was discarded. Try again or continue with rule results.',
        'invalid_response' => 'The answer failed safety validation and was discarded. Try again or continue with rule results.',
        'interrupted' => 'The request was interrupted. Your data is saved. Try again or continue with rule results.',
        'unexpected' => 'The request failed. Your data is saved. Try again or continue with rule results.',
    ],

];
