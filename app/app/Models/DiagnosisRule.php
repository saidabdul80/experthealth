<?php

namespace App\Models;

use App\Enums\RuleCategory;
use App\Enums\RuleStatus;
use Database\Factories\DiagnosisRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disease_id', 'rule_key', 'version', 'category', 'name', 'conditions', 'output', 'priority', 'status', 'source_reference', 'created_by', 'reviewed_by', 'reviewed_at', 'review_notes'])]
class DiagnosisRule extends Model
{
    /** @use HasFactory<DiagnosisRuleFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => RuleCategory::class,
            'conditions' => 'array',
            'output' => 'array',
            'status' => RuleStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
