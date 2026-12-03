<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KnowledgeDocumentRequest extends FormRequest
{
    /**
     * Authorization is enforced by policies in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
            'source_version' => ['nullable', 'string', 'max:64'],
            'content' => ['nullable', 'required_without:file', 'string', 'min:40', 'max:200000'],
            'file' => ['nullable', 'file', 'extensions:txt,md', 'mimetypes:text/plain,text/markdown,text/x-markdown', 'max:1024'],
        ];
    }
}
