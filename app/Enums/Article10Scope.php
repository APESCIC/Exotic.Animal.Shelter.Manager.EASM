<?php

namespace App\Enums;

enum Article10Scope: string
{
    case SpecimenSpecific = 'specimen_specific';
    case TransactionSpecific = 'transaction_specific';

    public function label(): string
    {
        return match ($this) {
            self::SpecimenSpecific => 'Specimen-specific',
            self::TransactionSpecific => 'Transaction-specific',
        };
    }
}
