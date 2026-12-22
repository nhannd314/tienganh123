<?php

namespace App\Http\Requests\Admin;

use App\Models\TuitionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveTuitionTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The learner the transfer is for and the month (one of those shown) it pays.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'month' => ['required', Rule::in(array_map(fn (CarbonImmutable $month): string => $month->format('Y-m'), TuitionPayment::shownMonths()))],
        ];
    }
}
