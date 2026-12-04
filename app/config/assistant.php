<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identity
    |--------------------------------------------------------------------------
    |
    | How the assistant is named in the interface and how it introduces itself.
    |
    */

    'name' => env('ASSISTANT_NAME', 'Intelligent Health Expert'),

    'short_name' => env('ASSISTANT_SHORT_NAME', 'Health Expert'),

    'setting' => env('ASSISTANT_SETTING', 'Kebbi State, Nigeria'),

    /*
    |--------------------------------------------------------------------------
    | Instructions
    |--------------------------------------------------------------------------
    |
    | Raise the version when the wording changes in meaning. A fingerprint of the
    | final text is added to it, so a stored assessment always identifies the
    | exact instructions that produced it.
    |
    */

    'prompt' => [
        'path' => resource_path('prompts/assistant.md'),
        'version' => '2026-12-03.3',
    ],

    // Sent in place of a staff message when an assessment is run without one.
    'assessment_request' => 'Reassess this patient using the current findings.',

    /*
    |--------------------------------------------------------------------------
    | Conversation Scope
    |--------------------------------------------------------------------------
    |
    | Every reply is classified as clinical, conversational or out of scope. The
    | lists below define the boundary that the assistant is told to keep.
    |
    */

    'scope' => [
        'clinical' => [
            'the care of the patient in this consultation',
            'medical, nursing, midwifery, pharmacy, laboratory and public health questions from staff',
            'how to explain a condition, test or plan to a patient or family',
            'referral, documentation and follow-up of the patient',
            'what to record or do next on this consultation page',
        ],
        'conversational' => [
            'greetings, thanks, acknowledgements and goodbyes',
            'what you are, what you can help with and how to use you',
        ],
        'out_of_scope' => [
            'politics, religion, sport, entertainment, trivia and news',
            'programming, mathematics homework, essays, translation or writing unrelated to patient care',
            'finance, legal, travel, shopping and personal or relationship advice',
            'identifying or discussing people other than this patient',
        ],
    ],

    'reply' => [
        // Guidance on length, because the reader has the patient in front of them.
        'words' => 35,
        'detailed_words' => 120,
        'list_items' => 3,
        'max_out_of_scope_sentences' => 2,
    ],

    // Guidance on the size of the assessment. The hard limits are below.
    'assessment' => [
        'differentials' => 4,
        'questions' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    */

    'limits' => [
        'message_characters' => 2000,
        'text_characters' => 2000,
        'item_characters' => 600,
        'name_characters' => 200,
        'items' => 12,
        'differentials' => 8,
        'loaded_messages' => 200,
    ],

    // A request with no result after this long is treated as interrupted.
    'stale_after_seconds' => 180,

    /*
    |--------------------------------------------------------------------------
    | Withheld Content
    |--------------------------------------------------------------------------
    |
    | Text that matches one of these patterns is never shown. Medicine amounts
    | are covered because the assistant does not prescribe.
    |
    */

    'withheld' => [
        'dosing' => '/\b\d+(?:[.,]\d+)?\s*(?:mg|mcg|µg|micrograms?|milligrams?|grams?|g|ml|iu|units?|tablets?|capsules?|drops?)\b(?!\s*(?:\/|per\b))|\b\d+(?:[.,]\d+)?\s*(?:mg|mcg|µg|g|ml)\s*\/\s*kg\b/iu',
        'provider' => '/\b(?:open\s?ai|chat\s?gpt|gpt-?\d)/iu',
    ],

];
