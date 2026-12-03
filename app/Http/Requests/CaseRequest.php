<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CaseCategory;
use App\Models\ApiSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('schema')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'omitted' => $this->boolean('omitted'),
            'needs_existing' => $this->boolean('needs_existing'),
            'accepted' => $this->input('outcome') === 'accepted',
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var ApiSchema $schema */
        $schema = $this->route('schema');
        $names = $schema->fields()->pluck('name')->all();

        return [
            'field_name' => ['nullable', 'string', Rule::in($names)],
            'category' => ['required', Rule::in(CaseCategory::values())],
            'title' => ['required', 'string', 'max:200'],
            'value' => ['nullable', 'string', 'max:2000'],
            'omitted' => ['boolean'],
            'accepted' => ['boolean'],
            'outcome' => ['required', 'in:accepted,rejected'],
            'expected_status' => ['required', 'integer', 'between:100,599'],
            'reason' => ['required', 'string', 'max:255'],
            'needs_existing' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'field_name.in' => 'Pick one of this schema\'s fields, or leave it blank for a whole-payload case.',
        ];
    }
}
