<?php

namespace App\Services\AI;

use App\Models\Patient;

/**
 * Best-effort removal of direct identifiers from free text before it leaves the
 * application. Automatic redaction is not perfect, so staff are also told not to
 * type identifiers into clinical notes.
 */
class FreeTextSanitizer
{
    /**
     * @param  list<string>  $otherNames  Additional names to remove, such as the treating clinician.
     */
    public function sanitize(?string $text, Patient $patient, array $otherNames = []): string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '';
        }

        $text = $this->removePhrases($text, array_filter([$patient->patient_number, $patient->phone, $patient->address]));
        $text = $this->removeDateOfBirth($text, $patient);
        $text = (string) preg_replace('/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.\p{L}{2,}/u', '[email removed]', $text);
        // Phone-shaped numbers and long identifiers. Space-separated clinical readings are left alone.
        $text = (string) preg_replace('/(?<![\d.])(?:\+\d{1,3}|0)(?:[\s\-()]{0,2}\d){8,12}(?!\d)/u', '[number removed]', $text);
        $text = (string) preg_replace('/(?<!\d)\d{9,}(?!\d)/u', '[number removed]', $text);
        $text = $this->removeNames($text, [$patient->name, ...$otherNames]);

        return mb_substr($text, 0, (int) config('clinical.context.max_text_length'));
    }

    /**
     * @param  array<array-key, string>  $phrases
     */
    private function removePhrases(string $text, array $phrases): string
    {
        foreach ($phrases as $phrase) {
            if (mb_strlen(trim($phrase)) >= 4) {
                $text = (string) preg_replace('/'.preg_quote(trim($phrase), '/').'/iu', '[removed]', $text);
            }
        }

        return $text;
    }

    private function removeDateOfBirth(string $text, Patient $patient): string
    {
        $formats = ['Y-m-d', 'd/m/Y', 'j/n/Y', 'm/d/Y', 'd-m-Y', 'd.m.Y', 'j F Y', 'j M Y', 'F j, Y', 'F j Y'];

        return $this->removePhrases(
            $text,
            array_map(fn (string $format): string => $patient->date_of_birth->format($format), $formats),
        );
    }

    /**
     * @param  list<string>  $names
     */
    private function removeNames(string $text, array $names): string
    {
        foreach ($names as $name) {
            foreach (preg_split('/[\s,.\-]+/u', $name) ?: [] as $part) {
                if (mb_strlen($part) >= 3) {
                    $text = (string) preg_replace('/(?<!\p{L})'.preg_quote($part, '/').'(?!\p{L})/iu', '[name]', $text);
                }
            }
        }

        return $text;
    }
}
