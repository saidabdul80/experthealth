<?php

namespace App\Models;

use App\Enums\Sex;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['patient_number', 'facility_id', 'user_id', 'name', 'date_of_birth', 'sex', 'phone', 'address'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<HealthFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(HealthFacility::class, 'facility_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PatientMedicalHistory, $this>
     */
    public function medicalHistories(): HasMany
    {
        return $this->hasMany(PatientMedicalHistory::class);
    }

    /**
     * @return HasMany<Consultation, $this>
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            $patient->patient_number ??= self::generateNumber();
        });
    }

    /**
     * Random rather than sequential, so a number reveals nothing about volume
     * and cannot be guessed from a neighbouring record.
     */
    public static function generateNumber(): string
    {
        do {
            $number = 'KB-'.Str::upper(Str::random(8));
        } while (self::query()->where('patient_number', $number)->exists());

        return $number;
    }

    public function ageInYears(): int
    {
        return (int) $this->date_of_birth->diffInYears(now());
    }

    public function ageInMonths(): int
    {
        return (int) $this->date_of_birth->diffInMonths(now());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'sex' => Sex::class,
        ];
    }
}
