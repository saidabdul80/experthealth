<?php

namespace App\Http\Controllers;

use App\Services\AI\DocumentationAssistant;
use Inertia\Inertia;
use Inertia\Response;

class DocumentationController extends Controller
{
    public function index(DocumentationAssistant $assistant): Response
    {
        return Inertia::render('Docs', [
            'sections' => config('documentation.sections'),
            'questions' => config('documentation.questions'),
            'chatAvailable' => $assistant->available(),
            'messageLimit' => (int) config('documentation.chat.message_characters'),
        ]);
    }
}
