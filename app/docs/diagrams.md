# Diagrams

These diagrams describe the code in this repository. GitHub and most Markdown viewers render them directly.

- [Architecture](#architecture)
- [Use cases](#use-cases)
- [Data model](#data-model)
- [Consultation activity](#consultation-activity)
- [Assessment sequence](#assessment-sequence)
- [Content review states](#content-review-states)

## Architecture

```mermaid
flowchart LR
    subgraph Browser
        UI["Vue 3 pages<br/>Inertia shells and Tailwind CSS"]
    end

    subgraph Laravel["Laravel application"]
        API["REST API under /api<br/>Sanctum session cookies"]
        Guard["Policies, role middleware,<br/>form requests, rate limits"]
        Picture["ClinicalPictureService"]
        Safety["ClinicalSafetyService<br/>built-in red flags"]
        Rules["RuleEngine<br/>reviewed and demo rules"]
        Assistant["DiagnosisAssistantService"]
        Reasoner["ClinicalReasoner"]
        Retrieval["KnowledgeRetrievalService"]
        Context["ClinicalContextBuilder<br/>FreeTextSanitizer"]
        Client["OpenAIClient"]
        Validator["AIResponseValidator"]
        Audit["AuditLogger"]
    end

    DB[("MySQL")]
    OpenAI["OpenAI Responses API"]

    UI -->|JSON| API --> Guard
    Guard --> Picture
    Guard --> Assistant
    Picture --> Safety
    Picture --> Rules
    Assistant --> Picture
    Assistant --> Reasoner
    Reasoner --> Retrieval
    Reasoner --> Context
    Reasoner --> Client
    Reasoner --> Validator
    Client -->|"minimised context, store: false"| OpenAI
    Guard --> Audit
    Rules --> DB
    Retrieval -->|full-text search| DB
    Assistant --> DB
    Audit --> DB
```

The browser never talks to OpenAI. The key is read from the server environment only.

## Use cases

```mermaid
flowchart LR
    Admin(["Administrator"])
    Staff(["Healthcare staff"])
    Clinician(["Staff with sign-off"])
    Patient(["Patient"])

    subgraph Administration
        U1["Manage users and facilities"]
        U2["Manage the catalogue"]
        U3["Write rules and reference documents"]
        U4["Activate reviewed rules"]
        U5["View reports and audit logs"]
    end

    subgraph Care["Clinical care in one facility"]
        C1["Register and find patients"]
        C2["Record findings and test results"]
        C3["See safety alerts and matched rules"]
        C4["Ask the AI assistant"]
        C5["Record the decision and complete"]
        C6["Amend a completed visit"]
        C7["Release advice to the patient"]
        C8["Review rules and documents"]
    end

    subgraph Portal["Patient portal"]
        P1["Read and print released summaries"]
    end

    Admin --> U1
    Admin --> U2
    Admin --> U3
    Admin --> U4
    Admin --> U5
    Staff --> C1
    Staff --> C2
    Staff --> C3
    Staff --> C4
    Clinician --> C5
    Clinician --> C6
    Clinician --> C7
    Clinician --> C8
    Clinician -. "can also do everything staff can" .-> Staff
    Patient --> P1
```

Administrators cannot open clinical records. A reviewer cannot approve content that they wrote.

## Data model

```mermaid
erDiagram
    HEALTH_FACILITIES ||--o{ USERS : employs
    HEALTH_FACILITIES ||--o{ PATIENTS : registers
    HEALTH_FACILITIES ||--o{ CONSULTATIONS : hosts
    USERS |o--o| PATIENTS : "portal account"
    USERS ||--o{ CONSULTATIONS : opens
    PATIENTS ||--o{ PATIENT_MEDICAL_HISTORIES : has
    PATIENTS ||--o{ CONSULTATIONS : attends
    CONSULTATIONS ||--o{ VITAL_SIGNS : records
    CONSULTATIONS ||--o{ CONSULTATION_SYMPTOMS : records
    CONSULTATIONS ||--o{ CONSULTATION_INVESTIGATIONS : records
    CONSULTATIONS ||--o{ RULE_MATCHES : produces
    CONSULTATIONS ||--o{ AI_CONVERSATIONS : holds
    CONSULTATIONS ||--o{ AI_ASSESSMENTS : receives
    CONSULTATIONS ||--o{ CLINICAL_DIAGNOSES : concludes
    SYMPTOMS ||--o{ CONSULTATION_SYMPTOMS : describes
    SYMPTOMS ||--o{ DISEASE_SYMPTOMS : links
    DISEASES ||--o{ DISEASE_SYMPTOMS : links
    DISEASES |o--o{ DIAGNOSIS_RULES : "is suggested by"
    DISEASES |o--o{ CLINICAL_DIAGNOSES : classifies
    INVESTIGATIONS ||--o{ CONSULTATION_INVESTIGATIONS : describes
    DIAGNOSIS_RULES ||--o{ RULE_MATCHES : evaluated
    AI_ASSESSMENTS |o--o{ RULE_MATCHES : snapshots
    AI_CONVERSATIONS ||--o{ AI_MESSAGES : contains
    AI_ASSESSMENTS |o--o{ AI_MESSAGES : answers
    AI_ASSESSMENTS |o--o{ CLINICAL_DIAGNOSES : informs
    CLINICAL_DIAGNOSES |o--o{ CLINICAL_DIAGNOSES : amends
    KNOWLEDGE_DOCUMENTS ||--o{ KNOWLEDGE_CHUNKS : "is split into"
    USERS |o--o{ AUDIT_LOGS : performs

    HEALTH_FACILITIES {
        bigint id PK
        string name
        string lga
        boolean active
    }
    USERS {
        bigint id PK
        string email UK
        string role
        bigint facility_id FK
        boolean can_sign_off
        boolean active
        boolean password_change_required
    }
    PATIENTS {
        bigint id PK
        string patient_number UK
        bigint facility_id FK
        bigint user_id FK "unique, nullable"
        string name
        date date_of_birth
        string sex
    }
    PATIENT_MEDICAL_HISTORIES {
        bigint id PK
        bigint patient_id FK
        string type "condition, allergy, medication, other"
        string description
    }
    CONSULTATIONS {
        bigint id PK
        bigint patient_id FK
        bigint facility_id FK
        bigint staff_id FK
        text chief_complaint
        string status "draft, in_progress, awaiting_review, completed"
        timestamp completed_at
    }
    VITAL_SIGNS {
        bigint id PK
        bigint consultation_id FK
        decimal temperature_c
        int systolic_bp
        int spo2
        timestamp recorded_at
    }
    SYMPTOMS {
        bigint id PK
        string code UK
        string name
    }
    CONSULTATION_SYMPTOMS {
        bigint consultation_id FK
        bigint symptom_id FK
        string presence "present, absent, unknown"
        int duration_days
        string severity
    }
    DISEASES {
        bigint id PK
        string code UK
        string name
    }
    DISEASE_SYMPTOMS {
        bigint disease_id FK
        bigint symptom_id FK
        string relationship
    }
    INVESTIGATIONS {
        bigint id PK
        string code UK
        string name
    }
    CONSULTATION_INVESTIGATIONS {
        bigint id PK
        bigint consultation_id FK
        bigint investigation_id FK
        string status
        string result
        decimal result_value
    }
    DIAGNOSIS_RULES {
        bigint id PK
        string rule_key "unique with version"
        int version
        string category
        json conditions
        json output
        string status
        bigint reviewed_by FK
    }
    RULE_MATCHES {
        bigint id PK
        bigint consultation_id FK
        bigint diagnosis_rule_id FK
        bigint assessment_id FK
        json evidence
        string outcome
    }
    KNOWLEDGE_DOCUMENTS {
        bigint id PK
        string title
        string source_url
        string source_version
        string status
        bigint reviewed_by FK
    }
    KNOWLEDGE_CHUNKS {
        bigint id PK
        bigint knowledge_document_id FK
        text content "full-text index"
        string section
        int position
    }
    AI_CONVERSATIONS {
        bigint id PK
        bigint consultation_id FK
        string status
    }
    AI_MESSAGES {
        bigint id PK
        bigint ai_conversation_id FK
        bigint assessment_id FK
        string role
        text content
    }
    AI_ASSESSMENTS {
        bigint id PK
        bigint consultation_id FK
        string idempotency_key
        string model
        string prompt_version
        json structured_output
        string status
        string urgency
        json rule_references
        json context_references
        int input_tokens
        int output_tokens
        int latency_ms
    }
    CLINICAL_DIAGNOSES {
        bigint id PK
        bigint consultation_id FK
        bigint ai_assessment_id FK
        string diagnosis_text
        string review_decision
        text approved_advice
        bigint reviewed_by FK
        timestamp released_at
        bigint amends_id FK
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string action
        string resource_type
        json metadata
    }
```

## Consultation activity

```mermaid
flowchart TD
    A([Start]) --> B["Find or register the patient"]
    B --> C["Record complaint, symptoms, vitals and history"]
    C --> D["Run built-in safety checks"]
    D --> E["Evaluate every live rule"]
    E --> F{"Urgent finding?"}
    F -- Yes --> G["Show the escalation now"]
    F -- No --> H["Show matched and possible rules"]
    G --> H
    H --> I{"Ask the assistant?"}
    I -- No --> Q
    I -- Yes --> J["Retrieve published reference passages"]
    J --> K["Build the minimised context"]
    K --> L["Call OpenAI"]
    L --> M{"Valid answer?"}
    M -- No --> N["Keep the data and show a clear error.<br/>Alerts and rules stay visible"]
    M -- Yes --> O["Save and show a provisional assessment.<br/>Urgency is never lowered"]
    N --> P{"More answers or results?"}
    O --> P
    P -- Yes --> C
    P -- No --> Q["Clinician with sign-off records the decision"]
    Q --> R["Complete: the record becomes read-only"]
    R --> S{"Release to the patient?"}
    S -- Yes --> T["Patient sees the approved summary"]
    S -- No --> U([End])
    T --> U
    R -. "audited amendment" .-> Q
```

## Assessment sequence

```mermaid
sequenceDiagram
    actor Staff
    participant UI as Vue workspace
    participant API as ConsultationMessageController
    participant DA as DiagnosisAssistantService
    participant CP as ClinicalPictureService
    participant CR as ClinicalReasoner
    participant KR as KnowledgeRetrievalService
    participant OC as OpenAIClient
    participant AI as OpenAI
    participant DB as Database

    Staff->>UI: Ask a question
    UI->>API: POST messages with Idempotency-Key
    API->>API: Check policy, input and rate limit
    API->>DA: assess(consultation, user, key, question)
    DA->>DB: Look up the key and take a lock
    DA->>CP: Run safety checks and rules
    CP-->>DA: Alerts, rule results, urgency
    DA->>DB: Save message, alerts and rule matches
    DA->>CR: reason(consultation, picture, question)
    CR->>KR: Find published passages
    KR->>DB: Full-text search
    KR-->>CR: Passages with source IDs
    CR->>CR: Build allowlisted, sanitised context
    CR->>OC: Send the request with a strict schema
    OC->>AI: POST /v1/responses, store false, streamed

    loop Each sentence of the reply
        AI-->>OC: Text
        OC-->>CR: Text
        CR->>CR: Check dose and provider wording, and the length of a refusal
        CR-->>UI: Checked sentence, provisional
    end

    alt Valid structured answer
        AI-->>OC: End of the JSON answer
        OC-->>CR: Text, tokens and latency
        CR->>CR: Validate structure, citations and dose wording
        CR-->>DA: Result
        DA->>DB: Save assessment with the highest urgency
    else Timeout, limit, refusal or invalid answer
        OC-->>DA: Failure code
        DA->>DB: Mark the assessment failed
    end

    DA->>DB: Audit entry without clinical text
    API-->>UI: Final event with the assessment or failure
    UI-->>Staff: Provisional result, or the text is withdrawn and a clear error shown with rule results
```

## Content review states

This is the life of a rule. Reference documents follow the same four-eyes review, then they are published and can later be archived.

```mermaid
stateDiagram-v2
    [*] --> Draft
    [*] --> Demo: seeded rules
    Draft --> InReview: administrator submits
    Demo --> InReview: administrator submits
    InReview --> Approved: another person with sign-off approves
    InReview --> Draft: changes requested
    Approved --> Active: administrator activates
    Active --> Inactive: administrator deactivates
    Demo --> Inactive: administrator deactivates
    Inactive --> Active: only if a reviewer approved it
    Active --> Draft: new version
    Inactive --> Draft: new version
    Draft --> [*]: administrator deletes
```
