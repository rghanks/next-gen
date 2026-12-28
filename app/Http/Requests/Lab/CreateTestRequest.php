<?php

declare(strict_types=1);

namespace App\Http\Requests\Lab;

use Illuminate\Foundation\Http\FormRequest;

class CreateTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:hospital_services,service'],
            'short_code' => ['nullable', 'string', 'max:50'],
            'display_name' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:100'],
            'is_group' => ['boolean'],
            'is_package' => ['nullable', 'boolean'],
            'flag' => ['nullable', 'string', 'in:test,lab_package'],
            'active' => ['nullable', 'boolean'],
            'sync_components' => ['nullable', 'boolean'],
            'tat' => ['nullable', 'integer', 'min:0'],
            'report_time' => ['nullable', 'integer', 'min:0'],
            'loinc_code' => ['nullable', 'string', 'max:50'],
            'specimen_type' => ['nullable', 'string', 'max:100'],
            'container' => ['nullable', 'string', 'max:100'],
            'sample_quantity' => ['nullable', 'numeric', 'min:0'],
            'sample_unit' => ['nullable', 'string', 'max:20'],
            'storage_instruction' => ['nullable', 'string', 'max:255'],
            'base_charge' => ['nullable', 'numeric', 'min:0'],
            'item_cost' => ['nullable', 'numeric', 'min:0'],
            'is_outsource' => ['boolean'],
            'component_ids' => ['nullable', 'array'],
            'component_ids.*' => ['integer', 'exists:hospital_services,id'],
        ];
    }
}
