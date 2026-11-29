<?php

use App\Models\LookupList;
use App\Models\Person;
use App\Support\LookupField;
use Database\Seeders\LookupSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->text('flags')->nullable()->change();
        });

        (new LookupSeeder)->run();

        $list = LookupList::key('person_flags');
        if ($list === null) {
            return;
        }

        Person::query()
            ->whereNotNull('flags')
            ->where('flags', '!=', '')
            ->orderBy('id')
            ->each(function (Person $person) use ($list): void {
                $raw = (string) $person->getRawOriginal('flags');
                if ($raw === '') {
                    return;
                }

                $decoded = json_decode($raw, true);
                $parts = is_array($decoded)
                    ? $decoded
                    : (preg_split('/\s*[,;|]\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [$raw]);

                $names = [];
                foreach ($parts as $part) {
                    $canonical = LookupField::ensureValue($list, (string) $part);
                    if ($canonical !== '') {
                        $names[] = $canonical;
                    }
                }

                $names = array_values(array_unique($names));
                DB::table('people')->where('id', $person->id)->update([
                    'flags' => $names === [] ? null : json_encode($names, JSON_UNESCAPED_UNICODE),
                ]);
            });
    }

    public function down(): void
    {
        Person::query()
            ->whereNotNull('flags')
            ->where('flags', '!=', '')
            ->orderBy('id')
            ->each(function (Person $person): void {
                $raw = (string) $person->getRawOriginal('flags');
                $decoded = json_decode($raw, true);
                if (! is_array($decoded)) {
                    return;
                }

                DB::table('people')->where('id', $person->id)->update([
                    'flags' => $decoded === [] ? null : implode(', ', $decoded),
                ]);
            });
    }
};
