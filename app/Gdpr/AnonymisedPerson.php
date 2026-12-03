<?php

namespace App\Gdpr;

use App\Enums\PersonCategory;
use App\Models\Person;

class AnonymisedPerson
{
    public const NAME = 'Anonymised person';

    public static function get(): Person
    {
        return Person::query()->firstOrCreate(
            ['is_system' => true, 'name' => self::NAME],
            [
                'category' => PersonCategory::Custom,
                'category_custom' => 'System',
                'email' => null,
                'phone' => null,
                'address_line1' => null,
                'address_line2' => null,
                'town_city' => null,
                'county' => null,
                'postcode' => null,
                'banned' => false,
                'homechecked' => false,
                'flags' => [],
                'notes' => null,
                'anonymised_at' => now(),
            ],
        );
    }
}
