<?php

namespace App\Http\Requests\ServiceRequests;

use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignServiceRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('assign', $this->route('service_request')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'officer_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')
                    ->where('is_active', true)
                    ->where('role_id', Role::for(RoleType::MaintenanceOfficer)->id),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'officer_id.required' => 'Please choose a maintenance officer.',
            'officer_id.exists' => 'Please choose an active maintenance officer.',
        ];
    }
}
