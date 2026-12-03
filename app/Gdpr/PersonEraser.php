<?php

namespace App\Gdpr;

use App\Enums\CitesAnnex;
use App\Models\AnimalControlCase;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CustomFieldValue;
use App\Models\Document;
use App\Models\Movement;
use App\Models\Payment;
use App\Models\Person;
use App\Models\PersonLegalHold;
use App\Models\Sponsorship;
use App\Models\WaitingListEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PersonEraser
{
    /**
     * @return list<PersonLegalHold>
     */
    public function previewHolds(Person $person): array
    {
        return $this->buildHolds($person, persist: false);
    }

    public function erase(Person $person): void
    {
        if ($person->is_system) {
            throw new \InvalidArgumentException('The system anonymised person cannot be erased.');
        }

        if ($person->anonymised_at !== null) {
            throw new \InvalidArgumentException('This person has already been erased.');
        }

        DB::transaction(function () use ($person): void {
            $this->buildHolds($person, persist: true);

            $anon = AnonymisedPerson::get();

            Movement::query()->where('person_id', $person->id)->update(['person_id' => $anon->id]);
            Payment::query()->where('person_id', $person->id)->update(['person_id' => $anon->id]);
            Sponsorship::query()->where('person_id', $person->id)->update(['person_id' => $anon->id]);
            Document::query()->where('person_id', $person->id)->update(['person_id' => null]);
            AnimalControlCase::query()->where('reporter_person_id', $person->id)->update(['reporter_person_id' => null]);

            foreach (Application::query()->where('person_id', $person->id)->get() as $application) {
                $application->forceFill([
                    'name' => 'Anonymised',
                    'email' => null,
                    'phone' => null,
                    'address_line1' => null,
                    'address_line2' => null,
                    'town_city' => null,
                    'county' => null,
                    'postcode' => null,
                    'message' => null,
                    'person_id' => null,
                ])->save();
            }

            foreach (WaitingListEntry::query()->where('person_id', $person->id)->get() as $entry) {
                $entry->forceFill([
                    'contact_name' => 'Anonymised',
                    'contact_phone' => null,
                    'contact_email' => null,
                    'person_id' => null,
                    'details' => null,
                ])->save();
            }

            CustomFieldValue::query()->where('person_id', $person->id)->delete();

            $personId = $person->id;
            Person::withoutEvents(function () use ($person): void {
                $person->forceFill([
                    'name' => 'Erased person',
                    'category_custom' => null,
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
                ])->save();
            });

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'auditable_type' => Person::class,
                'auditable_id' => $personId,
                'action' => 'erased',
                'old_values' => null,
                'new_values' => ['erased' => true],
                'created_at' => now(),
            ]);
        });
    }

    public function anonymiseExpiredHolds(): int
    {
        $count = 0;
        PersonLegalHold::query()
            ->whereNull('anonymised_at')
            ->whereDate('ends_on', '<', now()->toDateString())
            ->each(function (PersonLegalHold $hold) use (&$count): void {
                $hold->anonymiseHeldFields();
                $count++;
            });

        return $count;
    }

    /**
     * @return list<PersonLegalHold>
     */
    private function buildHolds(Person $person, bool $persist): array
    {
        $holds = [];
        $name = $person->name;
        $address = $this->formatAddress($person);

        foreach (Payment::query()->where('person_id', $person->id)->get() as $payment) {
            $received = $payment->received_on ? Carbon::parse($payment->received_on) : now();
            $ends = $this->endOfFinancialYearPlusSix($received);
            $holds[] = $this->makeHold($person, 'finance', 'legal_obligation', $name, $address, $received->toDateString(), $ends, $payment, $persist);
        }

        foreach (Sponsorship::query()->where('person_id', $person->id)->get() as $sponsorship) {
            $on = $sponsorship->starts_on ? Carbon::parse($sponsorship->starts_on) : now();
            $ends = $this->endOfFinancialYearPlusSix($on);
            $holds[] = $this->makeHold($person, 'finance', 'legal_obligation', $name, $address, $on->toDateString(), $ends, $sponsorship, $persist);
        }

        $movements = Movement::query()
            ->where('person_id', $person->id)
            ->with('animal')
            ->get();

        foreach ($movements as $movement) {
            $animal = $movement->animal;
            if ($animal === null) {
                continue;
            }

            $annex = $animal->cites_annex;
            if ($annex instanceof CitesAnnex && in_array($annex, [CitesAnnex::A, CitesAnnex::B], true)) {
                $left = $animal->deceased_at ? Carbon::parse($animal->deceased_at) : null;
                $ends = $left ? $left->copy()->addYears(6) : now()->addYears(50);
                $on = $movement->moved_at ? Carbon::parse($movement->moved_at) : now();
                $holds[] = $this->makeHold($person, 'cites_wtr', 'legal_obligation', $name, $address, $on->toDateString(), $ends->toDateString(), $movement, $persist);
            }

            if ($animal->hasDwaListing()) {
                $licenceEnd = $animal->dwaLicences()->max('expires_on');
                $base = $licenceEnd ? Carbon::parse($licenceEnd) : now();
                $ends = $base->copy()->addYears(6);
                $on = $movement->moved_at ? Carbon::parse($movement->moved_at) : now();
                $holds[] = $this->makeHold($person, 'dwa', 'legal_obligation', $name, $address, $on->toDateString(), $ends->toDateString(), $movement, $persist);
            }
        }

        foreach (AnimalControlCase::query()->where('reporter_person_id', $person->id)->get() as $case) {
            $on = $case->reported_at ? Carbon::parse($case->reported_at) : ($case->created_at ? Carbon::parse($case->created_at) : now());
            $ends = $on->copy()->addYears(6);
            $holds[] = $this->makeHold($person, 'incident', 'legal_claims', $name, $address, $on->toDateString(), $ends->toDateString(), $case, $persist);
        }

        // Animal Welfare Licensing 2018 holds only when config says APES holds such a licence.
        // No dedicated AWL record table yet.

        return $holds;
    }

    private function makeHold(
        Person $person,
        string $type,
        string $reason,
        string $name,
        ?string $address,
        string $heldOn,
        string $endsOn,
        mixed $source,
        bool $persist,
    ): PersonLegalHold {
        $hold = new PersonLegalHold([
            'person_id' => $person->id,
            'hold_type' => $type,
            'reason' => $reason,
            'held_name' => $name,
            'held_address' => $address,
            'held_on' => $heldOn,
            'ends_on' => $endsOn,
            'source_type' => $source::class,
            'source_id' => $source->id,
        ]);

        if ($persist) {
            $hold->save();
        }

        return $hold;
    }

    private function formatAddress(Person $person): ?string
    {
        $lines = array_filter([
            $person->address_line1,
            $person->address_line2,
            $person->town_city,
            $person->county,
            $person->postcode,
        ]);

        return $lines === [] ? null : implode(', ', $lines);
    }

    private function endOfFinancialYearPlusSix(Carbon $date): string
    {
        // UK FY ends 5 April; retain 6 years after end of FY of the transaction.
        $fyEnd = $date->month > 4 || ($date->month === 4 && $date->day > 5)
            ? Carbon::create($date->year + 1, 4, 5)
            : Carbon::create($date->year, 4, 5);

        return $fyEnd->addYears(6)->toDateString();
    }

}

