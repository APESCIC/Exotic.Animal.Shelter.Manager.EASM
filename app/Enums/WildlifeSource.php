<?php

namespace App\Enums;

enum WildlifeSource: string
{
    case CaptiveBred = 'captive_bred';
    case Wild = 'wild';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::CaptiveBred => 'Captive-bred',
            self::Wild => 'Wild',
            self::Unknown => 'Unknown',
        };
    }
}
