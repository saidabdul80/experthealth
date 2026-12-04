<?php

namespace App\Services\AI;

use App\Enums\AiFailure;
use App\Enums\AssessmentStatus;
use App\Enums\ConsultationAction;
use App\Enums\ReplyScope;
use App\Enums\Urgency;
use App\Exceptions\AIServiceException;
use JsonException;

/**
 * Treats model output as untrusted. Anything that does not match the contract,
 * or cites a source that was not supplied, is rejected outright.
 */
class AIResponseValidator
{
    private const array ASSESSMENT_LISTS = [
        'red_flags',
        'follow_up_questions',
        'differential_diagnoses',
        'recommended_investigations',
        'management_considerations',
        'limitations',
        'source_ids',
    ];

    public function __construct(private readonly ReplyGuard $guard) {}

    /**
     * @param  list<string>  $allowedSourceIds
     * @return array<string, mixed>
     *
     * @throws AIServiceException
     */
    public function validate(string $json, array $allowedSourceIds): array
    {
        try {
            $output = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AIServiceException(AiFailure::InvalidResponse, 'not valid JSON');
        }

        $output = $this->object($output, AssessmentSchema::definition()['required'], 'root');

        $this->enum($output['scope'], array_column(ReplyScope::cases(), 'value'), 'scope');
        $this->text($output['reply'], 'text_characters', 'reply');
        $this->enum($output['next_action'], array_column(ConsultationAction::cases(), 'value'), 'next_action');
        $this->enum($output['assessment_status'], array_column(AssessmentStatus::cases(), 'value'), 'assessment_status');
        $this->enum($output['urgency'], array_column(Urgency::cases(), 'value'), 'urgency');
        $this->text($output['summary'], 'text_characters', 'summary');

        foreach (['red_flags', 'follow_up_questions', 'limitations'] as $field) {
            $this->textList($output[$field], $field);
        }

        if ($output['referral_advice'] !== null) {
            $this->text($output['referral_advice'], 'text_characters', 'referral_advice');
        }

        foreach ($this->items($output['differential_diagnoses'], 'differentials', 'differential_diagnoses') as $item) {
            $item = $this->object($item, ['condition', 'reasoning', 'supporting_findings', 'contradictory_findings', 'missing_evidence', 'source_ids'], 'differential');
            $this->text($item['condition'], 'name_characters', 'condition');
            $this->text($item['reasoning'], 'text_characters', 'reasoning');
            $this->textList($item['supporting_findings'], 'supporting_findings');
            $this->textList($item['contradictory_findings'], 'contradictory_findings');
            $this->textList($item['missing_evidence'], 'missing_evidence');
            $this->sources($item['source_ids'], $allowedSourceIds);
        }

        foreach ($this->items($output['recommended_investigations'], 'items', 'recommended_investigations') as $item) {
            $item = $this->object($item, ['name', 'rationale'], 'investigation');
            $this->text($item['name'], 'name_characters', 'name');
            $this->text($item['rationale'], 'item_characters', 'rationale');
        }

        foreach ($this->items($output['management_considerations'], 'items', 'management_considerations') as $item) {
            $item = $this->object($item, ['text', 'source_ids'], 'management');
            $this->text($item['text'], 'item_characters', 'text');
            $this->sources($item['source_ids'], $allowedSourceIds);
        }

        $this->sources($output['source_ids'], $allowedSourceIds);

        return $this->guardReply($this->withholdDosing($this->limitToScope($output)));
    }

    /**
     * Only a clinical message produces an assessment. Anything else is a chat
     * turn and must leave no findings behind.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function limitToScope(array $output): array
    {
        if ($output['scope'] === ReplyScope::Clinical->value) {
            return $output;
        }

        return [
            ...$output,
            ...array_fill_keys(self::ASSESSMENT_LISTS, []),
            'assessment_status' => AssessmentStatus::NeedsInformation->value,
            'urgency' => Urgency::Undetermined->value,
            'referral_advice' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function guardReply(array $output): array
    {
        $result = $this->guard->clean($output['reply'], ReplyScope::from($output['scope']));

        if ($result['text'] === '') {
            $this->reject('reply was withheld');
        }

        return [...$output, 'reply' => $result['text'], 'reply_withheld' => $result['withheld']];
    }

    /**
     * The assistant must not prescribe. Items that name a dose are removed and
     * the removal is disclosed, instead of being silently shown.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function withholdDosing(array $output): array
    {
        $withheld = 0;
        $kept = [];

        foreach ($output['management_considerations'] as $item) {
            if ($this->guard->namesDose($item['text'])) {
                $withheld++;
            } else {
                $kept[] = $item;
            }
        }

        $output['management_considerations'] = $kept;

        if ($output['referral_advice'] !== null && $this->guard->namesDose($output['referral_advice'])) {
            $output['referral_advice'] = null;
            $withheld++;
        }

        if ($withheld > 0) {
            $output['limitations'][] = __('assistant.withheld.assessment', ['count' => $withheld]);
        }

        return $output;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function object(mixed $value, array $keys, string $label): array
    {
        if (! is_array($value)) {
            $this->reject("{$label} is not an object");
        }

        $missing = array_diff($keys, array_keys($value));
        $unexpected = array_diff(array_keys($value), $keys);

        if ($missing !== [] || $unexpected !== []) {
            $this->reject("{$label} has missing or unexpected fields");
        }

        return $value;
    }

    /**
     * @return list<mixed>
     */
    private function items(mixed $value, string $limit, string $label): array
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > (int) config("assistant.limits.{$limit}")) {
            $this->reject("{$label} is not a valid list");
        }

        return $value;
    }

    /**
     * @param  list<string>  $allowed
     */
    private function enum(mixed $value, array $allowed, string $label): void
    {
        if (! in_array($value, $allowed, true)) {
            $this->reject("{$label} has an unsupported value");
        }
    }

    private function text(mixed $value, string $limit, string $label): void
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > (int) config("assistant.limits.{$limit}")) {
            $this->reject("{$label} is not valid text");
        }
    }

    private function textList(mixed $value, string $label): void
    {
        foreach ($this->items($value, 'items', $label) as $item) {
            $this->text($item, 'item_characters', $label);
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function sources(mixed $value, array $allowed): void
    {
        foreach ($this->items($value, 'items', 'source_ids') as $sourceId) {
            if (! in_array($sourceId, $allowed, true)) {
                $this->reject('unknown source reference');
            }
        }
    }

    private function reject(string $reason): never
    {
        throw new AIServiceException(AiFailure::InvalidResponse, $reason);
    }
}
