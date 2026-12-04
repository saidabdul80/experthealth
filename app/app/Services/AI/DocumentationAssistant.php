<?php

namespace App\Services\AI;

use App\Contracts\AIClient;
use App\Enums\AiFailure;
use App\Enums\ReplyScope;
use App\Exceptions\AIServiceException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use JsonException;

class DocumentationAssistant
{
    public function __construct(
        private readonly AIClient $client,
        private readonly ReplyGuard $guard,
    ) {}

    public function available(): bool
    {
        return config('documentation.chat.enabled')
            && config('openai.enabled')
            && filled(config('openai.key'))
            && filled(config('openai.model'));
    }

    /**
     * @param  list<array{role: string, content: string}>  $history
     * @return array{reply: string, sources: list<array{id: string, title: string}>}
     */
    public function reply(string $message, array $history, string $visitor): array
    {
        if (! $this->available()) {
            throw new AIServiceException(AiFailure::Disabled);
        }

        /** @var list<array{id: string, title: string}> $sections */
        $sections = config('documentation.sections');
        $ids = array_column($sections, 'id');
        $response = $this->client->send(new AIRequest(
            file_get_contents(resource_path('prompts/documentation.md'))."\n\nUSER_GUIDE:\n"
                .json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            [...$history, ['role' => 'user', 'content' => $message]],
            'documentation_reply',
            [
                'type' => 'object',
                'additionalProperties' => false,
                'required' => ['reply', 'section_ids'],
                'properties' => [
                    'reply' => ['type' => 'string'],
                    'section_ids' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $ids]],
                ],
            ],
            hash_hmac('sha256', 'docs-visitor-'.$visitor, (string) config('app.key')),
        ));

        try {
            $output = json_decode($response->text, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AIServiceException(AiFailure::InvalidResponse);
        }

        $validator = Validator::make(['answer' => $output], [
            'answer' => ['required', 'array:reply,section_ids'],
            'answer.reply' => ['required', 'string', 'max:'.config('documentation.chat.reply_characters')],
            'answer.section_ids' => ['present', 'array', 'list', 'max:3'],
            'answer.section_ids.*' => ['required', 'string', 'distinct', Rule::in($ids)],
        ]);

        if ($validator->fails()) {
            throw new AIServiceException(AiFailure::InvalidResponse);
        }

        /** @var array{reply: string, section_ids: list<string>} $answer */
        $answer = $validator->validated()['answer'];
        $reply = $this->guard->clean($answer['reply'], ReplyScope::Conversational)['text'];

        if ($reply === '') {
            throw new AIServiceException(AiFailure::InvalidResponse);
        }

        return [
            'reply' => $reply,
            'sources' => array_values(array_map(
                fn (array $section): array => ['id' => $section['id'], 'title' => $section['title']],
                array_filter($sections, fn (array $section): bool => in_array($section['id'], $answer['section_ids'], true)),
            )),
        ];
    }
}
