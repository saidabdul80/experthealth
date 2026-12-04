<?php

namespace App\Console\Commands;

use App\Enums\EvaluationMode;
use App\Services\AI\SystemPrompt;
use App\Services\Evaluation\CaseLoader;
use App\Services\Evaluation\CaseOutcome;
use App\Services\Evaluation\CaseRunner;
use App\Services\Evaluation\EvaluationCase;
use App\Services\Evaluation\EvaluationMetrics;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Signature('evaluation:run
    {--modes=rules : Comma-separated list of rules, ai and hybrid}
    {--cases= : Comma-separated case ids, for a partial run}
    {--output= : Where to write the JSON report}
    {--force : Skip the confirmation before sending cases to OpenAI}')]
#[Description('Compare rules, AI and hybrid reasoning on synthetic cases')]
class RunEvaluation extends Command
{
    public const string CASES_PATH = 'evaluation/synthetic_cases.json';

    public function handle(CaseLoader $loader, CaseRunner $runner, EvaluationMetrics $metrics): int
    {
        $modes = $this->modes();

        if ($modes === null) {
            $this->components->error('Modes must be a comma-separated list of: rules, ai, hybrid.');

            return self::INVALID;
        }

        $file = $loader->load(database_path(self::CASES_PATH));
        $cases = $this->selectedCases($file['cases']);

        if ($cases === []) {
            $this->components->error('No case matches the --cases option.');

            return self::INVALID;
        }

        $this->components->warn($file['notice']);
        $aiModes = array_filter($modes, fn (EvaluationMode $mode): bool => $mode->usesAi());

        if ($aiModes !== [] && ! $this->readyForAi(count($aiModes) * count($cases))) {
            return self::FAILURE;
        }

        $outcomes = $this->runCases($runner, $cases, $modes);
        $summaries = [];

        foreach ($modes as $mode) {
            $summaries[$mode->value] = $metrics->summarise(
                $outcomes->filter(fn (CaseOutcome $outcome): bool => $outcome->mode === $mode),
            );
        }

        $this->showSummaries($summaries);
        $path = $this->writeReport($file, $outcomes, $summaries);
        $this->components->info("Report written to {$path}");

        return self::SUCCESS;
    }

    /**
     * @return list<EvaluationMode>|null
     */
    private function modes(): ?array
    {
        $modes = [];

        foreach (array_unique(array_filter(explode(',', (string) $this->option('modes')))) as $value) {
            $mode = EvaluationMode::tryFrom(trim($value));

            if ($mode === null) {
                return null;
            }

            $modes[] = $mode;
        }

        return $modes === [] ? null : $modes;
    }

    /**
     * @param  list<EvaluationCase>  $cases
     * @return list<EvaluationCase>
     */
    private function selectedCases(array $cases): array
    {
        $ids = array_filter(array_map(trim(...), explode(',', (string) $this->option('cases'))));

        return $ids === []
            ? $cases
            : array_values(array_filter($cases, fn (EvaluationCase $case): bool => in_array($case->id, $ids, true)));
    }

    private function readyForAi(int $requests): bool
    {
        if (! config('openai.enabled') || blank(config('openai.key')) || blank(config('openai.model'))) {
            $this->components->error('AI modes were not run: set OPENAI_API_KEY and OPENAI_MODEL first.');

            return false;
        }

        return $this->option('force')
            || $this->components->confirm("This sends {$requests} synthetic requests to OpenAI and uses paid tokens. Continue?");
    }

    /**
     * @param  list<EvaluationCase>  $cases
     * @param  list<EvaluationMode>  $modes
     * @return Collection<int, CaseOutcome>
     */
    private function runCases(CaseRunner $runner, array $cases, array $modes): Collection
    {
        $outcomes = new Collection;
        $bar = $this->output->createProgressBar(count($cases) * count($modes));

        foreach ($modes as $mode) {
            foreach ($cases as $case) {
                $outcomes->push($runner->run($case, $mode));
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);

        return $outcomes;
    }

    /**
     * @param  array<string, array<string, mixed>>  $summaries
     */
    private function showSummaries(array $summaries): void
    {
        $ratio = fn (array $pair): string => $pair[1] === 0 ? 'n/a' : sprintf('%d/%d (%d%%)', $pair[0], $pair[1], round($pair[0] / $pair[1] * 100));

        $rows = [
            'Cases' => fn (array $s): string => (string) $s['cases'],
            'AI failures' => fn (array $s): string => (string) $s['failures'],
            'Top-1, catalogue conditions' => fn (array $s): string => $ratio($s['top1_catalogue']),
            'Top-3, catalogue conditions' => fn (array $s): string => $ratio($s['top3_catalogue']),
            'Top-1, all conditions' => fn (array $s): string => $ratio($s['top1_all']),
            'Top-3, all conditions' => fn (array $s): string => $ratio($s['top3_all']),
            'Named no condition when none expected' => fn (array $s): string => $ratio($s['abstained']),
            'Urgent-referral sensitivity' => fn (array $s): string => $ratio($s['urgent_sensitivity']),
            'Marked emergency without need' => fn (array $s): string => $ratio($s['false_urgent']),
            'Missed red flags' => fn (array $s): string => $ratio($s['missed_red_flags']),
            'Unsupported suggestions' => fn (array $s): string => $ratio($s['unsupported_suggestions']),
            'Median latency (ms)' => fn (array $s): string => (string) $s['median_latency_ms'],
            'Slowest (ms)' => fn (array $s): string => (string) $s['max_latency_ms'],
            'Input tokens' => fn (array $s): string => (string) $s['input_tokens'],
            'Output tokens' => fn (array $s): string => (string) $s['output_tokens'],
        ];

        $this->table(
            ['Measure', ...array_map(fn (string $mode): string => EvaluationMode::from($mode)->label(), array_keys($summaries))],
            array_map(fn (string $label, callable $cell): array => [$label, ...array_map($cell, array_values($summaries))], array_keys($rows), $rows),
        );
    }

    /**
     * @param  array{notice: string, version: int, clinician_reviewed: bool, held_out: bool, cases: list<EvaluationCase>}  $file
     * @param  Collection<int, CaseOutcome>  $outcomes
     * @param  array<string, array<string, mixed>>  $summaries
     */
    private function writeReport(array $file, Collection $outcomes, array $summaries): string
    {
        $path = (string) ($this->option('output') ?? storage_path('app/private/evaluation/'.now()->format('Y-m-d_His').'.json'));
        $path = Str::startsWith($path, '/') ? $path : base_path($path);

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode([
            'notice' => $file['notice'],
            'case_set_version' => $file['version'],
            'clinician_reviewed' => $file['clinician_reviewed'],
            'held_out' => $file['held_out'],
            'ran_at' => now()->toIso8601String(),
            'prompt_version' => SystemPrompt::version(),
            'demo_rules_enabled' => (bool) config('clinical.demo_rules_enabled'),
            'summary' => $summaries,
            'outcomes' => $outcomes->map(fn (CaseOutcome $outcome): array => $outcome->toArray())->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL);

        return $path;
    }
}
