<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreLessonImageAudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The audio file pinned on the picture and the point it is pinned at, as fractions (0 to 1) of the picture size.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'mimes:mp3,mpga,m4a,wav,ogg,oga,webm', 'max:10240'],
            'x' => ['required', 'numeric', 'between:0,1'],
            'y' => ['required', 'numeric', 'between:0,1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'audio.required' => 'Hãy chọn một file audio.',
            'audio.mimes' => 'File phải là audio MP3, M4A, WAV, OGG hoặc WebM.',
            'audio.max' => 'File audio tối đa 10 MB.',
        ];
    }
}
