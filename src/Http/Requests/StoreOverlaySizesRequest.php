<?php

namespace Boonstoppel\LivewireOverlays\Http\Requests;

use Boonstoppel\LivewireOverlays\Support\OverlaySizeStore;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOverlaySizesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sizes' => ['required', 'array', 'min:1', 'max:'.OverlaySizeStore::MAX_ENTRIES_PER_REQUEST],
            'sizes.*' => ['required', 'array'],
            'sizes.*.width' => ['required', 'integer', 'min:'.OverlaySizeStore::MIN_WIDTH, 'max:'.OverlaySizeStore::MAX_WIDTH],
            'sizes.*.height' => ['required', 'integer', 'min:'.OverlaySizeStore::MIN_HEIGHT, 'max:'.OverlaySizeStore::MAX_HEIGHT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sizes.required' => 'Overlay dimensions are required.',
            'sizes.array' => 'Overlay dimensions must be sent as a map of sizes.',
            'sizes.*.width.integer' => 'Overlay width must be in whole pixels.',
            'sizes.*.height.integer' => 'Overlay height must be in whole pixels.',
        ];
    }
}
