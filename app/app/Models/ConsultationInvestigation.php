<?php

namespace App\Models;

use App\Enums\InvestigationStatus;
use Database\Factories\ConsultationInvestigationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_id', 'investigation_id', 'recorded_by', 'status', 'result', 'result_value', 'unit', 'reference_range', 'recorded_at'])]
class ConsultationInvestigation extends Model
{
    /** @use HasFactory<ConsultationInvestigationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<Investigation, $this>
     */
    public function investigation(): BelongsTo
    {
        return $this->belongsTo(Investigation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InvestigationStatus::class,
            'result_value' => 'decimal:3',
            'recorded_at' => 'datetime',
        ];
    }
}
