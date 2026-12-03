<?php

namespace App\Services\AI;

use App\Enums\FindingPresence;
use App\Enums\KnowledgeStatus;
use App\Models\Consultation;
use App\Models\KnowledgeChunk;
use App\Services\Clinical\RuleEvaluation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Finds passages from published reference documents only.
 */
class KnowledgeRetrievalService
{
    private const array STOP_WORDS = [
        'and', 'the', 'for', 'with', 'has', 'have', 'had', 'was', 'were', 'since', 'days', 'day', 'week', 'weeks',
        'patient', 'complains', 'reports', 'this', 'that', 'from', 'not', 'been', 'are', 'his', 'her', 'she', 'feels',
    ];

    /**
     * @param  Collection<int, RuleEvaluation>  $evaluations
     * @return Collection<int, KnowledgeChunk>
     */
    public function retrieve(Consultation $consultation, Collection $evaluations, ?string $question = null): Collection
    {
        $terms = $this->terms($consultation, $evaluations, $question);

        if ($terms === []) {
            return collect();
        }

        $query = KnowledgeChunk::query()
            ->with('document')
            ->whereHas('document', fn (Builder $document): Builder => $document->where('status', KnowledgeStatus::Published));

        $limit = (int) config('clinical.knowledge.max_chunks');

        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? $this->fullText($query, $terms, $limit)
            : $this->keywordMatch($query, $terms, $limit);
    }

    /**
     * @param  Builder<KnowledgeChunk>  $query
     * @param  list<string>  $terms
     * @return Collection<int, KnowledgeChunk>
     */
    private function fullText(Builder $query, array $terms, int $limit): Collection
    {
        $search = implode(' ', $terms);
        $match = 'MATCH(content) AGAINST (? IN NATURAL LANGUAGE MODE)';

        return $query
            ->whereRaw($match, [$search])
            ->orderByRaw("{$match} DESC", [$search])
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->toBase();
    }

    /**
     * Portable fallback for databases without MySQL full-text search.
     *
     * @param  Builder<KnowledgeChunk>  $query
     * @param  list<string>  $terms
     * @return Collection<int, KnowledgeChunk>
     */
    private function keywordMatch(Builder $query, array $terms, int $limit): Collection
    {
        return $query
            ->where(function (Builder $builder) use ($terms): void {
                foreach ($terms as $term) {
                    $builder->orWhereLike('content', "%{$term}%");
                }
            })
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->toBase()
            ->sortByDesc(fn (KnowledgeChunk $chunk): int => collect($terms)
                ->sum(fn (string $term): int => mb_substr_count(mb_strtolower($chunk->content), $term)))
            ->take($limit)
            ->values();
    }

    /**
     * @param  Collection<int, RuleEvaluation>  $evaluations
     * @return list<string>
     */
    private function terms(Consultation $consultation, Collection $evaluations, ?string $question): array
    {
        $phrases = collect([$consultation->chief_complaint, $question])
            ->merge($consultation->symptoms
                ->filter(fn ($finding): bool => $finding->presence === FindingPresence::Present)
                ->map(fn ($finding): string => $finding->symptom->name))
            ->merge($evaluations->map(fn (RuleEvaluation $evaluation): ?string => $evaluation->rule->disease?->name));

        $words = preg_split('/[^\p{L}]+/u', Str::lower($phrases->filter()->implode(' '))) ?: [];

        return array_slice(array_values(array_unique(array_filter(
            $words,
            fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::STOP_WORDS, true),
        ))), 0, 40);
    }
}
