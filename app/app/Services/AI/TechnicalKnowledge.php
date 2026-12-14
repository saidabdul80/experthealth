<?php

namespace App\Services\AI;

use App\Enums\AiFailure;
use App\Enums\ConsultationStatus;
use App\Enums\KnowledgeStatus;
use App\Enums\RuleStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Services\Clinical\ConditionEvaluator;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

/**
 * What the guide assistant knows about how the system is built: the project
 * documentation, and facts read from the running code so that they stay true.
 * Patient data, credentials and settings that hold secrets are never included.
 */
class TechnicalKnowledge
{
    public function text(): string
    {
        return once(fn (): string => implode("\n\n", array_filter([
            ...array_map($this->document(...), (array) config('documentation.technical.sources')),
            $this->facts(),
        ])));
    }

    private function document(string $path): ?string
    {
        $file = base_path($path);

        if (! File::isFile($file)) {
            return null;
        }

        return "## File: {$path}\n\n".$this->withoutExcludedSections(File::get($file));
    }

    /**
     * Drops whole sections, such as the list of demo passwords, by their heading.
     */
    private function withoutExcludedSections(string $markdown): string
    {
        $excluded = array_map('mb_strtolower', (array) config('documentation.technical.excluded_headings'));
        $kept = [];
        $skipLevel = null;

        foreach (explode("\n", $markdown) as $line) {
            if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $heading) === 1) {
                $level = strlen($heading[1]);

                if ($skipLevel !== null && $level <= $skipLevel) {
                    $skipLevel = null;
                }

                if ($skipLevel === null && in_array(mb_strtolower(trim($heading[2])), $excluded, true)) {
                    $skipLevel = $level;
                }
            }

            if ($skipLevel === null) {
                $kept[] = $line;
            }
        }

        return trim(implode("\n", $kept));
    }

    private function facts(): string
    {
        $sections = [
            'Installed framework' => ['Laravel '.app()->version()],
            'PHP packages (composer.json)' => $this->packages('composer.json', ['require', 'require-dev']),
            'JavaScript packages (package.json)' => $this->packages('package.json', ['dependencies', 'devDependencies']),
            'Source code by folder (app/)' => $this->classes(),
            'Database tables and columns' => $this->tables(),
            'Web pages' => $this->routes(fn (string $uri): bool => ! Str::startsWith($uri, ['api/', '_', 'up', 'storage/', 'sanctum/', 'docs/chat'])),
            'REST API endpoints' => $this->routes(fn (string $uri): bool => Str::startsWith($uri, 'api/')),
            'Built-in safety checks (config/clinical.php)' => array_map(
                fn (array $check): string => "{$check['title']}: {$check['urgency']}",
                (array) config('clinical.safety_checks'),
            ),
            'Rule condition operators' => [implode(', ', ConditionEvaluator::OPERATORS)],
            'Roles' => $this->labels(UserRole::cases()),
            'Consultation statuses' => $this->labels(ConsultationStatus::cases()),
            'Urgency levels' => $this->labels(Urgency::cases()),
            'Rule statuses' => $this->labels(RuleStatus::cases()),
            'Reference document statuses' => $this->labels(KnowledgeStatus::cases()),
            'Assistant failure codes' => array_map(fn (AiFailure $failure): string => $failure->value, AiFailure::cases()),
            'Assistant settings' => [
                'Instruction version: '.SystemPrompt::version(),
                'Request timeout: '.config('openai.timeout').' seconds, attempts: '.config('openai.max_attempts'),
                'Requests per user: '.config('openai.requests_per_minute').' a minute, '.config('openai.requests_per_day').' a day',
                'Reply length guidance: '.config('assistant.reply.words').' words, or '.config('assistant.reply.detailed_words').' when detail is asked for',
                'Conversation turns sent as context: '.config('clinical.context.max_history_messages'),
                'Reference passages per request: '.config('clinical.knowledge.max_chunks'),
            ],
            'Automated tests (tests/)' => $this->tests(),
        ];

        $text = "## Facts read from the running code\n";

        foreach ($sections as $title => $lines) {
            $text .= "\n### {$title}\n".implode("\n", array_map(fn (string $line): string => "- {$line}", $lines))."\n";
        }

        return $text;
    }

    /**
     * @param  list<string>  $groups
     * @return list<string>
     */
    private function packages(string $file, array $groups): array
    {
        $manifest = json_decode((string) @file_get_contents(base_path($file)), true);
        $lines = [];

        foreach ($groups as $group) {
            foreach ((array) ($manifest[$group] ?? []) as $name => $version) {
                $lines[] = "{$name} {$version} ({$group})";
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function classes(): array
    {
        return array_values(collect(File::allFiles(app_path()))
            ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
            ->groupBy(fn (SplFileInfo $file): string => $file->getRelativePath() ?: '.')
            ->sortKeys()
            ->map(fn ($files, string $folder): string => $folder.': '.$files
                ->map(fn (SplFileInfo $file): string => $file->getFilenameWithoutExtension())
                ->sort()
                ->implode(', '))
            ->all());
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        try {
            $skipped = (array) config('documentation.technical.excluded_tables');

            return array_values(collect(Schema::getTableListing(schemaQualified: false))
                ->reject(fn (string $table): bool => in_array($table, $skipped, true))
                ->sort()
                ->map(fn (string $table): string => $table.': '.collect(Schema::getColumns($table))
                    ->map(fn (array $column): string => $column['name'].' '.$column['type_name'].($column['nullable'] ? ' null' : ''))
                    ->implode(', '))
                ->all());
        } catch (Throwable) {
            return ['Not available: the database could not be read.'];
        }
    }

    /**
     * @param  callable(string): bool  $include
     * @return list<string>
     */
    private function routes(callable $include): array
    {
        return array_values(collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route): bool => $include($route->uri()))
            ->map(fn (RouteDefinition $route): string => implode('|', array_diff($route->methods(), ['HEAD'])).' /'.ltrim($route->uri(), '/'))
            ->unique()
            ->sort()
            ->all());
    }

    /**
     * @param  list<UserRole|ConsultationStatus|Urgency|RuleStatus|KnowledgeStatus>  $cases
     * @return list<string>
     */
    private function labels(array $cases): array
    {
        return array_map(fn (UserRole|ConsultationStatus|Urgency|RuleStatus|KnowledgeStatus $case): string => "{$case->value}: {$case->label()}", $cases);
    }

    /**
     * Test methods are counted, not the data sets that some of them repeat.
     *
     * @return list<string>
     */
    private function tests(): array
    {
        $files = collect(File::allFiles(base_path('tests')))
            ->filter(fn (SplFileInfo $file): bool => Str::endsWith($file->getFilename(), 'Test.php'))
            ->mapWithKeys(fn (SplFileInfo $file): array => [
                $file->getRelativePathname() => (int) preg_match_all('/function test_\w+/', $file->getContents()),
            ])
            ->sortKeys();

        return [
            "{$files->sum()} test methods in {$files->count()} files",
            ...$files->map(fn (int $count, string $file): string => "{$file}: {$count}")->values()->all(),
        ];
    }
}
