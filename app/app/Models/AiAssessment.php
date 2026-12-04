<?php

namespace App\Models;

use App\Enums\AiAssessmentState;
use App\Enums\ReplyScope;
use App\Enums\Urgency;
use Database\Factories\AiAssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['consultation_id', 'requested_by', 'idempotency_key', 'request_hash', 'model', 'prompt_version', 'input_hash', 'structured_output', 'scope', 'status', 'failure_code', 'urgency', 'safety_alerts', 'rule_references', 'context_references', 'input_tokens', 'output_tokens', 'latency_ms', 'is_demo_fixture'])]
class AiAssessment extends Model
{
    /** @use HasFactory<AiAssessmentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return HasMany<RuleMatch, $this>
     */
    public function ruleMatches(): HasMany
    {
        return $this->hasMany(RuleMatch::class, 'assessment_id');
    }

    /**
     * @return HasMany<AiMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'assessment_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'structured_output' => 'array',
            'scope' => ReplyScope::class,
            'status' => AiAssessmentState::class,
            'urgency' => Urgency::class,
            'safety_alerts' => 'array',
            'rule_references' => 'array',
            'context_references' => 'array',
            'is_demo_fixture' => 'boolean',
        ];
    }
}
