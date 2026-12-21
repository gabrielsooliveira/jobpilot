export interface StageOption {
    value: string;
    label: string;
    short_label: string;
    order: number;
    color: string;
}

export interface AutonomyModeOption {
    value: 'assistido' | 'semiautomatico' | 'automatico';
    label: string;
    description: string;
}

export interface SharedPageProps {
    app: {
        name: string;
        user: {
            id: number;
            name: string;
            email: string;
            headline: string;
        };
        autonomy_mode: 'assistido' | 'semiautomatico' | 'automatico';
        autonomy_label: string;
        ai_provider: string;
        pending_approvals_count: number;
        pending_replies_count: number;
        stages: StageOption[];
        autonomy_modes: AutonomyModeOption[];
    };
    flash: {
        success?: string | null;
        error?: string | null;
    };
    [key: string]: unknown;
}

export interface JobPlatform {
    id: number;
    slug: string;
    name: string;
    category: string;
    integration_mode: string | null;
    base_url: string | null;
    is_active: boolean;
    supports_auto_apply: boolean;
    last_synced_at: string | null;
    opportunities_count?: number;
}

export interface StageHistoryItem {
    id: number;
    from_stage: string | null;
    to_stage: string;
    actor: string;
    reason: string | null;
    created_at: string;
}

export interface JobOpportunity {
    id: number;
    title: string;
    company: string;
    location: string | null;
    work_model: 'remoto' | 'hibrido' | 'presencial';
    contract_type: string;
    salary_min: number | null;
    salary_max: number | null;
    salary_currency: string;
    url: string | null;
    description: string;
    requirements: string[] | null;
    posted_at: string | null;
    compatibility_score: number | null;
    adherence_level: 'alta' | 'media' | 'baixa' | null;
    matched_skills: string[] | null;
    missing_skills: string[] | null;
    recommendation_reason: string | null;
    analyzed_at: string | null;
    analysis_provider: string | null;
    platform?: JobPlatform | null;
    application?: JobApplication | null;
}

export interface JobApplication {
    id: number;
    job_opportunity_id: number;
    stage: string;
    applied_at: string | null;
    submission_mode: string;
    form_payload: Record<string, unknown> | null;
    unknown_questions: string[] | null;
    recruiter_name: string | null;
    recruiter_email: string | null;
    recruiter_phone: string | null;
    next_step_at: string | null;
    next_step_description: string | null;
    notes: string | null;
    last_activity_at: string | null;
    opportunity?: JobOpportunity;
    stage_histories?: StageHistoryItem[];
    messages?: CommunicationMessage[];
}

export interface CommunicationMessage {
    id: number;
    job_application_id: number | null;
    channel: 'email' | 'whatsapp';
    direction: 'inbound' | 'outbound';
    sender_name: string | null;
    sender_contact: string;
    subject: string | null;
    body: string;
    classification: string | null;
    ai_summary: string | null;
    suggested_reply: string | null;
    requires_reply: boolean;
    reply_approved_at: string | null;
    replied_at: string | null;
    reply_body: string | null;
    detected_stage: string | null;
    received_at: string;
    read_at: string | null;
    application?: JobApplication | null;
}

export interface PendingApproval {
    id: number;
    type: 'application_submit' | 'unknown_question' | 'reply_message';
    status: 'pending' | 'approved' | 'rejected';
    title: string;
    description: string;
    job_application_id: number | null;
    communication_message_id: number | null;
    payload: Record<string, any> | null;
    user_response: Record<string, any> | null;
    decided_at: string | null;
    created_at: string;
    application?: JobApplication | null;
    message?: CommunicationMessage | null;
}

export interface RoutineStep {
    number: number;
    name: string;
    status: string;
    detail: string;
}

export interface RoutineRun {
    id: number;
    trigger: string;
    status: string;
    steps: RoutineStep[] | null;
    summary: string | null;
    jobs_found: number;
    jobs_analyzed: number;
    applications_submitted: number;
    approvals_created: number;
    emails_processed: number;
    whatsapp_processed: number;
    stages_updated: number;
    started_at: string;
    finished_at: string | null;
}

export interface AuditLogItem {
    id: number;
    actor: string;
    action: string;
    description: string;
    created_at: string;
}
