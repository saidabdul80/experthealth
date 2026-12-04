<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demonstration Rules
    |--------------------------------------------------------------------------
    |
    | Seeded rules are illustrative and have not been clinically reviewed. They
    | are only evaluated while this is enabled and are always labelled as demo
    | content. Turn it off so that only reviewed and activated rules can match.
    |
    */

    'demo_rules_enabled' => (bool) env('CLINICAL_DEMO_RULES', true),

    'rules' => [
        'max_depth' => 5,
        'max_conditions' => 40,
    ],

    'knowledge' => [
        'chunk_characters' => 900,
        'max_chunks' => 5,
        // Too common to help a search.
        'ignored_words' => [
            'and', 'the', 'for', 'with', 'has', 'have', 'had', 'was', 'were', 'since', 'days', 'day', 'week', 'weeks',
            'patient', 'complains', 'reports', 'this', 'that', 'from', 'not', 'been', 'are', 'his', 'her', 'she', 'feels',
        ],
    ],

    // A reading at or above either value counts as elevated. Illustrative, like the checks below.
    'elevated_blood_pressure' => [
        'systolic' => 140,
        'diastolic' => 90,
    ],

    'context' => [
        'max_history_messages' => 10,
        'max_text_length' => 2000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Built-in Safety Checks
    |--------------------------------------------------------------------------
    |
    | Deterministic red flags that run before, and independently of, any AI
    | request. They cannot be edited or switched off from the admin interface.
    | Thresholds are illustrative and need clinical review before real use.
    |
    */

    'safety_checks' => [
        [
            'code' => 'severe_chest_pain',
            'title' => 'Severe chest pain',
            'message' => 'Escalate immediately. Assess for a cardiac or respiratory emergency before continuing.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'symptoms.chest_pain', 'operator' => 'eq', 'value' => 'present'],
                ['field' => 'symptoms.chest_pain.severity', 'operator' => 'eq', 'value' => 'severe'],
            ]],
        ],
        [
            'code' => 'chest_pain',
            'title' => 'Chest pain reported',
            'message' => 'Chest pain needs prompt clinical assessment. It is not evidence of hypertension.',
            'urgency' => 'prompt_review',
            'conditions' => ['all' => [
                ['field' => 'symptoms.chest_pain', 'operator' => 'eq', 'value' => 'present'],
            ]],
        ],
        [
            'code' => 'severe_breathing_difficulty',
            'title' => 'Severe breathing difficulty',
            'message' => 'Escalate immediately. Support breathing and check oxygen saturation.',
            'urgency' => 'emergency_review',
            'conditions' => ['any' => [
                ['all' => [
                    ['field' => 'symptoms.breathlessness', 'operator' => 'eq', 'value' => 'present'],
                    ['field' => 'symptoms.breathlessness.severity', 'operator' => 'eq', 'value' => 'severe'],
                ]],
                ['field' => 'vitals.spo2', 'operator' => 'lt', 'value' => 90],
            ]],
        ],
        [
            'code' => 'altered_consciousness',
            'title' => 'Altered consciousness',
            'message' => 'Escalate immediately. Assess airway, breathing, circulation and blood glucose.',
            'urgency' => 'emergency_review',
            'conditions' => ['any' => [
                ['field' => 'symptoms.altered_consciousness', 'operator' => 'eq', 'value' => 'present'],
                ['field' => 'symptoms.convulsions', 'operator' => 'eq', 'value' => 'present'],
            ]],
        ],
        [
            'code' => 'fever_with_neck_stiffness',
            'title' => 'Fever with neck stiffness',
            'message' => 'Escalate immediately. Central nervous system infection needs urgent assessment.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'symptoms.neck_stiffness', 'operator' => 'eq', 'value' => 'present'],
                ['any' => [
                    ['field' => 'symptoms.fever', 'operator' => 'eq', 'value' => 'present'],
                    ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38],
                ]],
            ]],
        ],
        [
            'code' => 'adult_hypotension',
            'title' => 'Low blood pressure',
            'message' => 'Systolic pressure below 90 mmHg. Assess for shock immediately.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'patient.age_years', 'operator' => 'gte', 'value' => 12],
                ['field' => 'vitals.systolic_bp', 'operator' => 'lt', 'value' => 90],
            ]],
        ],
        [
            'code' => 'severe_hypertension',
            'title' => 'Very high blood pressure',
            'message' => 'Repeat the measurement correctly and assess for acute organ involvement.',
            'urgency' => 'prompt_review',
            'conditions' => ['any' => [
                ['field' => 'vitals.systolic_bp', 'operator' => 'gte', 'value' => 180],
                ['field' => 'vitals.diastolic_bp', 'operator' => 'gte', 'value' => 120],
            ]],
        ],
        [
            'code' => 'severe_tachycardia',
            'title' => 'Very fast pulse',
            'message' => 'Pulse of 130 or more in a patient aged 12 or over. Assess urgently.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'patient.age_years', 'operator' => 'gte', 'value' => 12],
                ['field' => 'vitals.pulse', 'operator' => 'gte', 'value' => 130],
            ]],
        ],
        [
            'code' => 'severe_tachypnoea',
            'title' => 'Very fast breathing',
            'message' => 'Respiratory rate of 30 or more in a patient aged 12 or over. Assess urgently.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'patient.age_years', 'operator' => 'gte', 'value' => 12],
                ['field' => 'vitals.respiratory_rate', 'operator' => 'gte', 'value' => 30],
            ]],
        ],
        [
            'code' => 'young_infant_fever',
            'title' => 'Fever in a young infant',
            'message' => 'Fever in an infant under 2 months needs emergency assessment.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'patient.age_months', 'operator' => 'lt', 'value' => 2],
                ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38],
            ]],
        ],
        [
            'code' => 'very_high_fever',
            'title' => 'Very high temperature',
            'message' => 'Temperature of 40 °C or more. Assess promptly and begin cooling measures per local policy.',
            'urgency' => 'prompt_review',
            'conditions' => ['all' => [
                ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 40],
            ]],
        ],
        [
            'code' => 'hypothermia',
            'title' => 'Low body temperature',
            'message' => 'Temperature below 35 °C. Assess for sepsis or exposure immediately.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'vitals.temperature_c', 'operator' => 'lt', 'value' => 35],
            ]],
        ],
        [
            'code' => 'unable_to_drink',
            'title' => 'Unable to drink',
            'message' => 'Inability to drink is a danger sign. Assess hydration immediately.',
            'urgency' => 'emergency_review',
            'conditions' => ['all' => [
                ['field' => 'symptoms.unable_to_drink', 'operator' => 'eq', 'value' => 'present'],
            ]],
        ],
        [
            'code' => 'coughing_blood',
            'title' => 'Coughing blood',
            'message' => 'Assess promptly and consider infection control precautions.',
            'urgency' => 'prompt_review',
            'conditions' => ['all' => [
                ['field' => 'symptoms.haemoptysis', 'operator' => 'eq', 'value' => 'present'],
            ]],
        ],
        [
            'code' => 'critical_glucose',
            'title' => 'Critical blood glucose',
            'message' => 'Recorded glucose is in a critical range. Escalate immediately and repeat the test.',
            'urgency' => 'emergency_review',
            'conditions' => ['any' => [
                ['field' => 'investigations.random_glucose.value', 'operator' => 'lt', 'value' => 3],
                ['field' => 'investigations.random_glucose.value', 'operator' => 'gte', 'value' => 20],
            ]],
        ],
    ],

];
