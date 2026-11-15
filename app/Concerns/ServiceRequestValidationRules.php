<?php

namespace App\Concerns;

use App\Enums\RequestPriority;
use App\Models\RequestCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ServiceRequestValidationRules
{
    /**
     * Get the validation rules for the details of a service request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function serviceRequestRules(): array
    {
        return [
            'request_category_id' => ['required', 'integer', Rule::exists(RequestCategory::class, 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'priority' => ['required', Rule::enum(RequestPriority::class)],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * Get the custom messages for the service request validation rules.
     *
     * @return array<string, string>
     */
    protected function serviceRequestMessages(): array
    {
        return [
            'request_category_id.required' => 'Please choose the type of problem.',
            'request_category_id.exists' => 'Please choose a valid category.',
            'title.min' => 'The title should briefly describe the problem (at least 5 characters).',
            'description.min' => 'Please describe the problem in a little more detail (at least 10 characters).',
            'location.required' => 'Tell us where the problem is, for example "Hostel B, Room 204".',
            'attachment.mimes' => 'Evidence must be a photo (JPG, PNG, WEBP) or a PDF document.',
            'attachment.max' => 'Evidence files may not be larger than 5 MB.',
        ];
    }
}
