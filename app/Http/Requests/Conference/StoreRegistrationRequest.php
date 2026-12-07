<?php

namespace App\Http\Requests\Conference;

use App\Enums\AttendanceMode;
use App\Enums\ParticipantCategory;
use App\Rules\ValidPaperCodeRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:120'],
            'participant_category' => ['required', 'string', Rule::enum(ParticipantCategory::class)],
            'attendance_mode' => ['required', 'string', Rule::enum(AttendanceMode::class)],
            'paper_code' => ['nullable', 'string', new ValidPaperCodeRule()],
            'privacy_consent' => ['required', 'accepted'],
        ];
    }
}
