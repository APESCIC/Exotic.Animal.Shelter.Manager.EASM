<?php

namespace App\Http\Requests;

use App\Enums\ObservationTypeKind;
use App\Enums\UserRole;
use App\Models\Animal;
use App\Models\ObservationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkAnimalObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->user()?->role;

        return $role instanceof UserRole && $role->canRecordObservations();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'observed_on' => ['required', 'date'],
            'enclosure_id' => ['nullable', 'integer', Rule::exists('enclosures', 'id')],
            'location' => ['nullable', 'string', 'max:255'],
            'rows' => ['required', 'array'],
            'rows.*.include' => ['sometimes', 'boolean'],
            'rows.*.types' => ['nullable', 'array'],
            'rows.*.types.*' => ['nullable'],
        ];
    }

    /**
     * @return list<array{animal: Animal, type: ObservationType, lookup_value_id: ?int, value_text: ?string}>
     */
    public function resolvedEntries(): array
    {
        $rows = $this->input('rows', []);
        if (! is_array($rows)) {
            return [];
        }

        $entries = [];
        foreach ($rows as $animalId => $row) {
            if (! is_array($row) || empty($row['include'])) {
                continue;
            }

            $animal = Animal::query()->find($animalId);
            if ($animal === null) {
                continue;
            }

            $types = ObservationType::activeForSpecies($animal->species);
            $typeInputs = is_array($row['types'] ?? null) ? $row['types'] : [];

            foreach ($types as $type) {
                $raw = $typeInputs[$type->id] ?? null;
                $parsed = $this->parseCell($type, $raw);
                if ($parsed === null) {
                    continue;
                }

                $entries[] = [
                    'animal' => $animal,
                    'type' => $type,
                    'lookup_value_id' => $parsed['lookup_value_id'],
                    'value_text' => $parsed['value_text'],
                ];
            }
        }

        return $entries;
    }

    /**
     * @return array{lookup_value_id: ?int, value_text: ?string}|null
     */
    private function parseCell(ObservationType $type, mixed $raw): ?array
    {
        $blank = $raw === null || $raw === '';

        if ($blank) {
            if ($type->suppress_blanks) {
                return null;
            }

            return [
                'lookup_value_id' => null,
                'value_text' => null,
            ];
        }

        if ($type->usesSheetValues()) {
            $valueText = trim((string) $raw);
            if (! in_array($valueText, $type->sheetValueOptions(), true)) {
                return null;
            }

            return [
                'lookup_value_id' => null,
                'value_text' => $valueText,
            ];
        }

        if ($type->kind === ObservationTypeKind::ValueList) {
            return [
                'lookup_value_id' => (int) $raw,
                'value_text' => null,
            ];
        }

        $valueText = trim((string) $raw);
        if ($valueText === '') {
            return $type->suppress_blanks ? null : [
                'lookup_value_id' => null,
                'value_text' => null,
            ];
        }

        return [
            'lookup_value_id' => null,
            'value_text' => $valueText,
        ];
    }
}
