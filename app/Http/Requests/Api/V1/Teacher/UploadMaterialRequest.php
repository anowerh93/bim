<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Services\Material\MaterialService;
use Illuminate\Foundation\Http\FormRequest;

class UploadMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // offering ownership enforced by MaterialService
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Type is also validated by content in MaterialService.
            'file' => ['required', 'file', 'max:'.(MaterialService::MAX_BYTES / 1024)],
        ];
    }
}
