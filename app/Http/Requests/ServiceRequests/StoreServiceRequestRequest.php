<?php

namespace App\Http\Requests\ServiceRequests;

use App\Concerns\ServiceRequestValidationRules;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequestRequest extends FormRequest
{
    use ServiceRequestValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ServiceRequest::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->serviceRequestRules();
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->serviceRequestMessages();
    }

    /**
     * Get the validated details of the new request (without the evidence file).
     *
     * @return array{request_category_id: int, title: string, description: string, location: string, priority: string}
     */
    public function serviceRequestAttributes(): array
    {
        return [
            'request_category_id' => $this->integer('request_category_id'),
            'title' => $this->string('title')->toString(),
            'description' => $this->string('description')->toString(),
            'location' => $this->string('location')->toString(),
            'priority' => $this->string('priority')->toString(),
        ];
    }
}
