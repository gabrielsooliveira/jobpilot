<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline')->default('');
            $table->text('summary')->nullable();
            $table->json('target_roles')->nullable();
            $table->json('areas')->nullable();
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->json('education')->nullable();
            $table->json('experiences')->nullable();
            $table->json('technical_skills')->nullable();
            $table->json('behavioral_skills')->nullable();
            $table->json('languages')->nullable();
            $table->json('preferred_locations')->nullable();
            $table->json('work_models')->nullable();
            $table->json('contract_types')->nullable();
            $table->unsignedInteger('desired_salary_min')->nullable();
            $table->unsignedInteger('desired_salary_max')->nullable();
            $table->string('resume_path')->nullable();
            $table->longText('resume_text')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('phone')->nullable();
            $table->string('autonomy_mode')->default('semiautomatico');
            $table->unsignedTinyInteger('min_auto_apply_score')->default(80);
            $table->unsignedSmallInteger('daily_apply_limit')->default(10);
            $table->string('ai_provider')->default('local');
            $table->string('ai_model')->nullable();
            $table->text('ai_api_key')->nullable();
            $table->string('ai_base_url')->nullable();
            $table->text('email_config')->nullable();
            $table->text('whatsapp_config')->nullable();
            $table->timestamp('lgpd_consent_at')->nullable();
            $table->json('profile_improvement_tips')->nullable();
            $table->timestamps();
        });

        Schema::create('job_platforms', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category')->default('manual_assistido');
            $table->string('integration_mode')->nullable();
            $table->string('base_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('supports_auto_apply')->default(false);
            $table->json('config')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_platform_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->string('fingerprint', 64);
            $table->string('title');
            $table->string('company');
            $table->string('location')->nullable();
            $table->string('work_model')->default('remoto');
            $table->string('contract_type')->default('CLT');
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->string('salary_currency', 8)->default('BRL');
            $table->text('url')->nullable();
            $table->longText('description');
            $table->json('requirements')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->unsignedTinyInteger('compatibility_score')->nullable();
            $table->string('adherence_level')->nullable();
            $table->json('matched_skills')->nullable();
            $table->json('missing_skills')->nullable();
            $table->text('recommendation_reason')->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->string('analysis_provider')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'fingerprint']);
            $table->index(['user_id', 'compatibility_score']);
            $table->index(['user_id', 'company']);
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_opportunity_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('stage')->default('vaga_identificada');
            $table->timestamp('applied_at')->nullable();
            $table->string('submission_mode')->default('assistido');
            $table->json('form_payload')->nullable();
            $table->json('unknown_questions')->nullable();
            $table->string('recruiter_name')->nullable();
            $table->string('recruiter_email')->nullable();
            $table->string('recruiter_phone')->nullable();
            $table->timestamp('next_step_at')->nullable();
            $table->string('next_step_description')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'stage']);
        });

        Schema::create('application_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('from_stage')->nullable();
            $table->string('to_stage');
            $table->string('actor')->default('agent');
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['job_application_id', 'created_at']);
        });

        Schema::create('communication_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_application_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel')->default('email');
            $table->string('direction')->default('inbound');
            $table->string('external_message_id')->nullable();
            $table->string('sender_name')->nullable();
            $table->string('sender_contact');
            $table->string('subject')->nullable();
            $table->longText('body');
            $table->string('classification')->nullable();
            $table->text('ai_summary')->nullable();
            $table->text('suggested_reply')->nullable();
            $table->boolean('requires_reply')->default(false);
            $table->timestamp('reply_approved_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->text('reply_body')->nullable();
            $table->string('detected_stage')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'channel', 'requires_reply']);
        });

        Schema::create('pending_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('status')->default('pending');
            $table->string('title');
            $table->text('description');
            $table->foreignId('job_application_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('communication_message_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('payload')->nullable();
            $table->json('user_response')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('routine_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('trigger')->default('manual');
            $table->string('status')->default('running');
            $table->json('steps')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedInteger('jobs_found')->default(0);
            $table->unsignedInteger('jobs_analyzed')->default(0);
            $table->unsignedInteger('applications_submitted')->default(0);
            $table->unsignedInteger('approvals_created')->default(0);
            $table->unsignedInteger('emails_processed')->default(0);
            $table->unsignedInteger('whatsapp_processed')->default(0);
            $table->unsignedInteger('stages_updated')->default(0);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor')->default('agent');
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('description');
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('routine_runs');
        Schema::dropIfExists('pending_approvals');
        Schema::dropIfExists('communication_messages');
        Schema::dropIfExists('application_stage_histories');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_opportunities');
        Schema::dropIfExists('job_platforms');
        Schema::dropIfExists('candidate_profiles');
    }
};
