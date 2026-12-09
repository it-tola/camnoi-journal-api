<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEditorialStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(PaymentStatus::class)],
        ];
    }
}
