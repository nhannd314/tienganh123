<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreLessonImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * One or more pictures added to the lesson at once.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'max:20'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.required' => 'Hãy chọn ít nhất một ảnh.',
            'images.*.image' => 'Tệp phải là ảnh.',
            'images.*.mimes' => 'Tệp phải là ảnh JPG, PNG, WebP hoặc GIF.',
            'images.*.max' => 'Mỗi ảnh tối đa 5 MB.',
        ];
    }
}
