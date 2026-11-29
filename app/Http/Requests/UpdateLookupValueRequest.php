<?php

namespace App\Http\Requests;

use App\Models\LookupList;
use App\Models\LookupValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLookupValueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var LookupList $list */
        $list = $this->route('lookupList');
        /** @var LookupValue $value */
        $value = $this->route('lookupValue');
        $value->loadMissing('speciesAttribute');

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('lookup_values', 'name')
                    ->where(fn ($query) => $query->where('lookup_list_id', $list->id))
                    ->ignore($value->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'active' => ['sometimes', 'boolean'],
        ];

        if ($list->key === 'species') {
            $ignoreId = $value->speciesAttribute?->id;
            $rules = array_merge($rules, [
                'scientific_name' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('species_attributes', 'scientific_name')->ignore($ignoreId),
                ],
                'taxonomic_group' => ['nullable', 'string', 'max:255'],
                'cites_appendix' => ['nullable', 'string', 'max:255'],
                'dwa_listed' => ['nullable', 'string', 'max:255'],
                'gb_wtr_annex' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:5000'],
                'checked_on' => ['nullable', 'date'],
            ]);
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'active' => $this->boolean('active'),
        ]);
    }
}
