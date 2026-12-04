<?php

namespace App\Http\Controllers;

use App\Exceptions\AIServiceException;
use App\Http\Requests\DocumentationChatRequest;
use App\Services\AI\DocumentationAssistant;
use Illuminate\Http\JsonResponse;

class DocumentationChatController extends Controller
{
    public function store(DocumentationChatRequest $request, DocumentationAssistant $assistant): JsonResponse
    {
        /** @var array{message: string, history?: list<array{role: string, content: string}>} $data */
        $data = $request->validated();

        try {
            return response()->json(['data' => $assistant->reply(
                $data['message'],
                $data['history'] ?? [],
                (string) $request->ip(),
            )])->header('Cache-Control', 'no-store');
        } catch (AIServiceException) {
            return response()->json([
                'message' => 'The guide assistant is unavailable right now. You can still search and read the guide. Please try again later.',
            ], 503)->header('Cache-Control', 'no-store');
        }
    }
}
