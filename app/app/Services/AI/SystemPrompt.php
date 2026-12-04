<?php

namespace App\Services\AI;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * Builds the instructions from the prompt file and the assistant configuration.
 */
final class SystemPrompt
{
    public static function text(): string
    {
        $values = [
            '{{name}}' => config('assistant.name'),
            '{{setting}}' => config('assistant.setting'),
            '{{words}}' => config('assistant.reply.words'),
            '{{detailed_words}}' => config('assistant.reply.detailed_words'),
            '{{list_items}}' => config('assistant.reply.list_items'),
            '{{differentials}}' => config('assistant.assessment.differentials'),
            '{{questions}}' => config('assistant.assessment.questions'),
        ];

        foreach ((array) config('assistant.scope') as $scope => $topics) {
            $values["{{scope_{$scope}}}"] = Arr::join((array) $topics, '; ');
        }

        return trim(strtr(File::get((string) config('assistant.prompt.path')), $values));
    }

    /**
     * Changes with any edit to the wording or to the values placed in it.
     */
    public static function version(): string
    {
        return config('assistant.prompt.version').'+'.substr(hash('sha256', self::text()), 0, 8);
    }
}
