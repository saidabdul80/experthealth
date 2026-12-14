<?php

namespace App\Http\Controllers;

use App\Exceptions\AIServiceException;
use App\Http\Requests\DocumentationChatRequest;
use App\Http\Streaming\EventStream;
use App\Services\AI\DocumentationAssistant;
use Closure;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DocumentationChatController extends Controller
{
    /**
     * A client that accepts an event stream receives the reply while it is
     * written, then the same result that other clients receive.
     */
    public function store(DocumentationChatRequest $request, DocumentationAssistant $assistant): Response
    {
        /** @var array{message: string, history?: list<array{role: string, content: string}>} $data */
        $data = $request->validated();
        $answer = fn (?Closure $onReply): array => $assistant->reply($data['message'], $data['history'] ?? [], (string) $request->ip(), $onReply);
        $unavailable = __('documentation.unavailable');

        if (in_array('text/event-stream', $request->getAcceptableContentTypes(), true)) {
            return EventStream::response(
                fn (Closure $emit) => $emit('done', ['data' => $answer(fn (string $text) => $emit('reply', ['text' => $text]))]),
                fn (Throwable $exception): ?array => $exception instanceof AIServiceException ? ['status' => 503, 'message' => $unavailable] : null,
            );
        }

        try {
            return response()->json(['data' => $answer(null)])->header('Cache-Control', 'no-store');
        } catch (AIServiceException) {
            return response()->json(['message' => $unavailable], 503)->header('Cache-Control', 'no-store');
        }
    }
}
