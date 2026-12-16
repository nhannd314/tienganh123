<?php

namespace App\Http\Requests;

use App\Services\VocabularyTestPaper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreVocabularyTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'words' => ['required', 'string', 'max:20000'],
            'paper_count' => ['required', 'integer', 'min:1', 'max:'.VocabularyTestPaper::MAX_PAPERS],
            'with_answers' => ['boolean'],
        ];
    }

    /**
     * Every line must follow the "apple [n] quả táo" format, within the word limit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('words')) {
                    return;
                }

                ['words' => $words, 'invalid' => $invalid] = app(VocabularyTestPaper::class)->parse($this->string('words')->toString());

                if ($invalid !== []) {
                    $validator->errors()->add('words', 'Sai định dạng (cần dạng "apple [n] quả táo"): '.collect($invalid)->take(5)->map(fn (string $line): string => Str::limit($line, 40))->implode('; ').(count($invalid) > 5 ? '...' : ''));
                } elseif ($words === []) {
                    $validator->errors()->add('words', 'Bạn chưa nhập từ nào.');
                } elseif (count($words) > VocabularyTestPaper::MAX_WORDS) {
                    $validator->errors()->add('words', 'Mỗi đề tối đa '.VocabularyTestPaper::MAX_WORDS.' từ.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'Tiêu đề tối đa 120 ký tự.',
            'words.required' => 'Bạn chưa nhập từ nào.',
            'words.max' => 'Danh sách từ quá dài.',
            'paper_count.required' => 'Bạn chưa chọn số lượng mã đề.',
            'paper_count.integer' => 'Số lượng mã đề phải là số nguyên.',
            'paper_count.min' => 'Cần ít nhất 1 mã đề.',
            'paper_count.max' => 'Tối đa '.VocabularyTestPaper::MAX_PAPERS.' mã đề.',
        ];
    }
}
