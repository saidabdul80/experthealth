<?php

namespace App\Services\Clinical;

use App\Enums\Urgency;

final readonly class SafetyAlert
{
    /**
     * @param  list<array{field: string, operator: string, value: mixed, actual: string|int|float|null}>  $evidence
     */
    public function __construct(
        public string $code,
        public string $title,
        public string $message,
        public Urgency $urgency,
        public string $source,
        public array $evidence = [],
    ) {}

    /**
     * @return array{code: string, title: string, message: string, urgency: string, source: string, evidence: list<array{field: string, operator: string, value: mixed, actual: string|int|float|null}>}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'title' => $this->title,
            'message' => $this->message,
            'urgency' => $this->urgency->value,
            'source' => $this->source,
            'evidence' => $this->evidence,
        ];
    }
}
