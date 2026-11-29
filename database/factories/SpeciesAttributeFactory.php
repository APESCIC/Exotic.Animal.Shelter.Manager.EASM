<?php

namespace Database\Factories;

use App\Models\LookupValue;
use App\Models\SpeciesAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpeciesAttribute>
 */
class SpeciesAttributeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lookup_value_id' => LookupValue::factory(),
            'scientific_name' => fake()->unique()->bothify('Genus ####'),
            'taxonomic_group' => 'Reptile - Snake',
            'cites_appendix' => 'II',
            'dwa_listed' => 'no',
            'gb_wtr_annex' => 'B',
            'notes' => null,
            'checked_on' => '2026-11-23',
        ];
    }
}
