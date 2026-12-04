export type Urgency =
    | 'undetermined'
    | 'routine_review'
    | 'prompt_review'
    | 'emergency_review';

export type ConsultationStatus =
    | 'draft'
    | 'in_progress'
    | 'awaiting_review'
    | 'completed';

export type Presence = 'present' | 'absent' | 'unknown';

export type Severity = 'mild' | 'moderate' | 'severe';

export type MedicalHistory = {
    id: number;
    type: 'condition' | 'allergy' | 'medication' | 'other';
    description: string;
};

export type Patient = {
    id: number;
    patient_number: string;
    name: string;
    date_of_birth: string;
    age: string;
    sex: 'female' | 'male';
    phone: string | null;
    address: string | null;
    has_portal_account: boolean;
    consultations_count?: number;
    last_visit_at?: string | null;
    medical_histories?: MedicalHistory[];
    created_at: string;
};

export type CatalogueItem = {
    id: number;
    code: string;
    name: string;
    description?: string | null;
    active: boolean;
};

export type Investigation = CatalogueItem & {
    default_unit: string | null;
    default_reference_range: string | null;
};

export type Disease = CatalogueItem & {
    symptoms?: { symptom_id: number; name: string; relationship: string }[];
    rules_count?: number;
};

export type ReferenceData = {
    symptoms: CatalogueItem[];
    diseases: Disease[];
    investigations: Investigation[];
};

export type Facility = {
    id: number;
    name: string;
    lga: string;
    address: string | null;
    active: boolean;
    staff_count?: number;
    patients_count?: number;
};

export type VitalMeasure =
    | 'temperature_c'
    | 'systolic_bp'
    | 'diastolic_bp'
    | 'pulse'
    | 'respiratory_rate'
    | 'spo2'
    | 'weight_kg'
    | 'height_cm';

export type Vitals = Record<VitalMeasure, number | null> & {
    id: number;
    recorded_at: string;
};

export type ConsultationSymptom = {
    id: number;
    symptom_id: number;
    code: string;
    name: string;
    presence: Presence;
    duration_days: number | null;
    severity: Severity | null;
    notes: string | null;
};

export type InvestigationRecord = {
    id: number;
    investigation_id: number;
    name: string;
    status: 'requested' | 'resulted' | 'cancelled';
    result: string | null;
    unit: string | null;
    reference_range: string | null;
    recorded_at: string | null;
    created_at: string;
};

export type SafetyAlert = {
    code: string;
    title: string;
    message: string;
    urgency: Urgency;
    source: 'built_in' | 'rule' | 'demo_rule';
    evidence: string[];
};

export type RuleFinding = {
    id: number;
    name: string;
    version: number;
    disease: string | null;
    outcome: 'matched' | 'possible';
    is_demo: boolean;
    summary: string | null;
    urgency: Urgency;
    considerations: string[];
    suggested_investigations: string[];
    source_reference: string | null;
    supporting: string[];
    contradicting: string[];
    missing: string[];
};

export type ClinicalPicture = {
    urgency: Urgency;
    urgency_label: string;
    alerts: SafetyAlert[];
    rules: RuleFinding[];
};

/** A step on the consultation page. */
export type ConsultationAction =
    | 'none'
    | 'record_vitals'
    | 'edit_symptoms'
    | 'edit_notes'
    | 'add_investigation'
    | 'request_review'
    | 'clinical_review';

export type AssessmentOutput = {
    /** Absent on records made before the conversation had its own reply. */
    scope?: 'clinical' | 'conversational' | 'out_of_scope';
    reply?: string;
    reply_withheld?: number;
    next_action?: ConsultationAction;
    assessment_status:
        | 'needs_information'
        | 'provisional_assessment'
        | 'urgent_review'
        | 'insufficient_evidence';
    summary: string;
    urgency: Urgency;
    red_flags: string[];
    follow_up_questions: string[];
    differential_diagnoses: {
        condition: string;
        reasoning: string;
        supporting_findings: string[];
        contradictory_findings: string[];
        missing_evidence: string[];
        source_ids: string[];
    }[];
    recommended_investigations: { name: string; rationale: string }[];
    management_considerations: { text: string; source_ids: string[] }[];
    referral_advice: string | null;
    limitations: string[];
    source_ids: string[];
};

export type AssessmentSource = {
    source_id: string;
    document_id: number;
    title: string;
    section: string | null;
    source_version: string | null;
    source_url: string | null;
    excerpt: string;
};

export type Assessment = {
    id: number;
    status: 'pending' | 'completed' | 'failed';
    failure_code: string | null;
    failure_message: string | null;
    urgency: Urgency;
    urgency_label: string;
    output: AssessmentOutput | null;
    sources: AssessmentSource[];
    is_demo_fixture: boolean;
    created_at: string;
};

export type ChatMessage = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    author: string | null;
    assessment?: Assessment | null;
    created_at: string;
};

export type ReviewDecision = 'accepted' | 'edited' | 'rejected' | 'manual';

export type Diagnosis = {
    id: number;
    disease_id: number | null;
    disease: string | null;
    diagnosis_text: string;
    ai_assessment_id: number | null;
    review_decision: ReviewDecision;
    review_decision_label: string;
    reasoning: string | null;
    management_plan: string | null;
    referral: string | null;
    approved_advice: string | null;
    reviewed_by: string;
    reviewed_at: string;
    released_at: string | null;
    amends_id: number | null;
    amendment_reason: string | null;
};

export type ConsultationSummary = {
    id: number;
    chief_complaint: string;
    status: ConsultationStatus;
    status_label: string;
    patient?: {
        id: number;
        name: string;
        patient_number: string;
        age: number;
        sex: string;
    };
    staff?: string;
    urgency?: Urgency | null;
    diagnosis?: string | null;
    released_at?: string | null;
    created_at: string;
    completed_at: string | null;
};

export type Consultation = {
    id: number;
    chief_complaint: string;
    history: string | null;
    examination_notes: string | null;
    status: ConsultationStatus;
    status_label: string;
    facility: string;
    staff: string;
    created_at: string;
    completed_at: string | null;
    patient: Patient;
    symptoms: ConsultationSymptom[];
    vitals: Vitals[];
    investigations: InvestigationRecord[];
    picture: ClinicalPicture;
    latest_assessment: Assessment | null;
    diagnosis: Diagnosis | null;
    previous_diagnoses: Diagnosis[];
    permissions: {
        update: boolean;
        sign_off: boolean;
        amend: boolean;
        release: boolean;
    };
};

export type AssessmentReply = {
    assessment: Assessment;
    messages: ChatMessage[];
    consultation: Consultation;
};

export type ConditionOperator =
    | 'eq'
    | 'neq'
    | 'in'
    | 'gt'
    | 'gte'
    | 'lt'
    | 'lte'
    | 'between'
    | 'known'
    | 'missing';

export type ConditionLeaf = {
    field: string;
    operator: ConditionOperator;
    value?: string | number | (string | number)[] | null;
};

export type ConditionGroup =
    | { all: ConditionNode[] }
    | { any: ConditionNode[] };

export type ConditionNode = ConditionLeaf | ConditionGroup;

export type RuleField = {
    field: string;
    label: string;
    group: string;
    type: 'choice' | 'number' | 'text';
    options: string[];
};

export type RuleStatus =
    | 'draft'
    | 'demo'
    | 'in_review'
    | 'approved'
    | 'active'
    | 'inactive';

export type Rule = {
    id: number;
    rule_key: string;
    version: number;
    category: 'diagnostic' | 'safety';
    name: string;
    disease_id: number | null;
    disease?: string | null;
    conditions: ConditionGroup;
    output: {
        summary: string;
        urgency: Urgency;
        suggested_investigations: string[];
        considerations: string[];
    };
    priority: number;
    status: RuleStatus;
    status_label: string;
    editable: boolean;
    source_reference: string | null;
    created_by?: string | null;
    reviewed_by?: string | null;
    reviewed_at: string | null;
    review_notes: string | null;
    can_review: boolean;
    updated_at: string;
};

export type KnowledgeStatus =
    | 'draft'
    | 'in_review'
    | 'approved'
    | 'published'
    | 'archived';

export type KnowledgeDocument = {
    id: number;
    title: string;
    source_url: string | null;
    source_version: string | null;
    content?: string;
    status: KnowledgeStatus;
    status_label: string;
    editable: boolean;
    chunks_count?: number;
    created_by?: string | null;
    reviewed_by?: string | null;
    reviewed_at: string | null;
    review_notes: string | null;
    can_review: boolean;
    updated_at: string;
};

export type AuditLog = {
    id: number;
    actor: string | null;
    actor_role: string | null;
    action: string;
    resource_type: string;
    resource_id: number | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
};

export type Datum = { label: string; value: number };

export type Report = {
    from: string;
    to: string;
    totals: {
        patients: number;
        facilities: number;
        consultations: number;
        completed: number;
    };
    by_status: Datum[];
    by_week: Datum[];
    by_facility: Datum[];
    diseases: Datum[];
    ai: {
        requests: number;
        completed: number;
        failed: number;
        input_tokens: number;
        output_tokens: number;
        average_latency_ms: number | null;
    };
    reviews: Datum[];
};

export type PortalVisit = {
    id: number;
    date: string;
    facility: string;
    chief_complaint: string;
    diagnosis: string | null;
    approved_advice: string | null;
    referral: string | null;
    clinician: string | null;
    released_at: string | null;
};

export type PortalProfile = {
    name: string;
    patient_number: string;
    date_of_birth: string;
    sex: string;
    phone: string | null;
    address: string | null;
    facility: string;
};
