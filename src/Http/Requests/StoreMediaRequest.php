<?php

namespace Shazzoo\ContentCatalogApi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An image for the media library, sent as multipart/form-data. SVG is left
 * out: it can carry scripts.
 */
final class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.(int) config('shazzoo_media.max_size', 51200)],
            'alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'purpose' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
