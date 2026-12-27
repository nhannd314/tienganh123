<?php

namespace App\Http\Requests;

use App\Enums\HomeworkSubmissionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHomeworkSubmissionRequest extends FormRequest
{
    /**
     * The route lets only a signed-in learner who may learn the lesson through.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * One file, at most 2 MB: a recording as the browser makes it (WebM, MP4 or Ogg; an audio-only WebM or MP4 is detected
     * as a video), or a photo the page already shrank. Homework given to the teacher directly comes without a file.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $typeRules = ['required', Rule::enum(HomeworkSubmissionType::class)];

        if ($this->input('type') === HomeworkSubmissionType::Manual->value) {
            return ['type' => $typeRules];
        }

        $fileRules = $this->input('type') === HomeworkSubmissionType::Audio->value
            ? ['mimetypes:audio/webm,video/webm,audio/mp4,video/mp4,audio/x-m4a,audio/ogg,application/ogg']
            : ['mimes:jpg,jpeg,png,webp'];

        return [
            'type' => $typeRules,
            'file' => ['required', 'file', 'max:2048', ...$fileRules],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'File quá lớn (tối đa 2 MB).',
            'file.uploaded' => 'File quá lớn hoặc tải lên bị lỗi.',
            'file.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'file.mimetypes' => 'Bản ghi âm không đúng định dạng.',
        ];
    }
}
