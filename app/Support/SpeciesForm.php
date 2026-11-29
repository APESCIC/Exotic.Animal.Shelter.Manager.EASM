<?php

namespace App\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SpeciesForm
{
    public static function prepare(FormRequest $request, string $field = 'species'): void
    {
        if (! $request->filled('species_pick') && $request->filled($field)) {
            $incoming = trim((string) $request->input($field));
            $allowed = LookupField::allowedNames('species', $incoming);
            if (in_array($incoming, $allowed, true)) {
                $request->merge(['species_pick' => $incoming]);
            } else {
                $request->merge([
                    'species_pick' => '__other__',
                    'species_other' => $incoming,
                ]);
            }
        }

        $pick = (string) $request->input('species_pick', '');
        $species = $pick === '__other__'
            ? trim((string) $request->input('species_other', ''))
            : ($pick !== '' ? trim($pick) : trim((string) $request->input($field, '')));

        $request->merge([$field => $species]);
    }

    public static function validatePick(Validator $validator, FormRequest $request, ?string $current = null): void
    {
        $pick = (string) $request->input('species_pick', '');
        if ($pick === '__other__') {
            if (trim((string) $request->input('species_other', '')) === '') {
                $validator->errors()->add('species_other', 'Type the species name when choosing Other.');
            }

            return;
        }

        if ($pick === '') {
            return;
        }

        $allowed = LookupField::allowedNames('species', $current);
        if (! in_array($pick, $allowed, true)) {
            $validator->errors()->add('species_pick', 'Choose a species from the list, or Other (type in).');
        }
    }
}
