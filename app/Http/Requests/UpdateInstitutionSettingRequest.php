<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInstitutionSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'letterhead_text' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'academic_program_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'signer_title' => ['nullable', 'string', 'max:255'],
            'signer_email' => ['nullable', 'email', 'max:255'],
            'payment_due_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'late_fee_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'payment_reminder_days' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'overdue_alert_days' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'privacy_policy' => ['nullable', 'string', 'max:100000'],
            'cookies_policy' => ['nullable', 'string', 'max:100000'],
            'student_manual' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'remove_student_manual' => ['sometimes', 'boolean'],
        ];
    }
}
