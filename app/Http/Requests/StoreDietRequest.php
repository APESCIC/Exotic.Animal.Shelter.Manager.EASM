<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Diet;
use App\Support\LookupField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDietRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role;

        return $role instanceof UserRole && $role->canManageMedical();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $diet = $this->route('diet');
        $diet = $diet instanceof Diet ? $diet : null;
        $animal = $this->route('animal');
        $currentName = $diet?->name;

        return [
            'name' => ['required', 'string', 'max:255', Rule::in(LookupField::allowedNames('diet', $currentName))],
            'details' => ['nullable', 'string', 'max:5000'],
            'started_on' => ['nullable', 'date'],
            'ended_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
