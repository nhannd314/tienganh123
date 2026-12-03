<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLessonImageAudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The new point of a pinned audio when it is dragged; the file itself is not replaced here.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'x' => ['required', 'numeric', 'between:0,1'],
            'y' => ['required', 'numeric', 'between:0,1'],
        ];
    }
}
