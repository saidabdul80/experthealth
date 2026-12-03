<?php

namespace App\Models;

use Database\Factories\DiseaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'active'])]
class Disease extends Model
{
    /** @use HasFactory<DiseaseFactory> */
    use HasFactory;

    /**
     * @return HasMany<DiseaseSymptom, $this>
     */
    public function diseaseSymptoms(): HasMany
    {
        return $this->hasMany(DiseaseSymptom::class);
    }

    /**
     * @return HasMany<DiagnosisRule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(DiagnosisRule::class);
    }

    /**
     * @return BelongsToMany<Symptom, $this>
     */
    public function symptoms(): BelongsToMany
    {
        return $this->belongsToMany(Symptom::class, 'disease_symptoms')->withPivot('relationship')->withTimestamps();
    }

    /**
     * @param  Builder<Disease>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
