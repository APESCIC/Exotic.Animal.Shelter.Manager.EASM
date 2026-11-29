<?php

use App\Models\Animal;
use App\Models\LookupList;
use App\Models\LookupValue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('animals') || ! Schema::hasTable('lookup_values')) {
            return;
        }

        $this->matchColumn('species', 'species');
        $this->matchColumn('colour', 'colour');
        $this->matchBreed();
    }

    public function down(): void
    {
        // Matching is idempotent normalisation; no reverse.
    }

    private function matchColumn(string $listKey, string $column): void
    {
        $list = LookupList::key($listKey);
        if ($list === null) {
            return;
        }

        $values = $list->values()->get();
        if ($values->isEmpty()) {
            return;
        }

        Animal::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->orderBy('id')
            ->each(function (Animal $animal) use ($column, $list, $values): void {
                $raw = trim((string) $animal->getRawOriginal($column));
                if ($raw === '') {
                    return;
                }
                $match = $values->first(fn (LookupValue $value): bool => strcasecmp($value->name, $raw) === 0);
                if ($match !== null && $match->name !== $raw) {
                    DB::table('animals')->where('id', $animal->id)->update([$column => $match->name]);
                }
            });
    }

    private function matchBreed(): void
    {
        $breedList = LookupList::key('breed');
        $legacyList = LookupList::key('breed_type');

        Animal::query()
            ->whereNotNull('breed_type')
            ->where('breed_type', '!=', '')
            ->orderBy('id')
            ->each(function (Animal $animal) use ($breedList, $legacyList): void {
                $raw = trim((string) $animal->getRawOriginal('breed_type'));
                if ($raw === '') {
                    return;
                }

                $canonical = null;
                foreach (array_filter([$breedList, $legacyList]) as $list) {
                    $match = $list->values()
                        ->get()
                        ->first(fn (LookupValue $value): bool => strcasecmp($value->name, $raw) === 0);
                    if ($match !== null) {
                        $canonical = $match->name;
                        break;
                    }
                }

                if ($canonical !== null && $canonical !== $raw) {
                    DB::table('animals')->where('id', $animal->id)->update(['breed_type' => $canonical]);
                }
            });
    }
};
