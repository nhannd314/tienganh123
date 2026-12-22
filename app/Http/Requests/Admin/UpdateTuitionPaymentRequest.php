<?php

namespace App\Http\Requests\Admin;

use App\Models\TuitionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTuitionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The learner and the month (one of those shown) with the amount paid (0 for not paid), the
     * day it was paid and an optional note.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'month' => ['required', Rule::in(array_map(fn (CarbonImmutable $month): string => $month->format('Y-m'), TuitionPayment::shownMonths()))],
            'amount' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'paid_on' => ['nullable', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Bạn chưa nhập số tiền.',
            'amount.integer' => 'Số tiền phải là số nguyên.',
        ];
    }
}
