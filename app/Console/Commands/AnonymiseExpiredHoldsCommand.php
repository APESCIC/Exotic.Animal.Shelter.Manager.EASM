<?php

namespace App\Console\Commands;

use App\Gdpr\PersonEraser;
use Illuminate\Console\Command;

class AnonymiseExpiredHoldsCommand extends Command
{
    protected $signature = 'easm:anonymise-expired-holds';

    protected $description = 'Anonymise person legal-hold snapshots whose end date has passed';

    public function handle(PersonEraser $eraser): int
    {
        $count = $eraser->anonymiseExpiredHolds();
        $this->info("Anonymised {$count} expired legal hold(s).");

        return self::SUCCESS;
    }
}
