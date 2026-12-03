<?php

namespace App\Gdpr;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Movement;
use App\Models\Person;
use App\Models\SubjectAccessRequest;
use App\Models\WaitingListEntry;
use App\Support\Csv;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use ZipArchive;

class SubjectAccessExporter
{
    /**
     * @return array<string, array{label: string, rows: list<array<string, mixed>>}>
     */
    public function inventory(Person $person): array
    {
        return [
            'person' => [
                'label' => 'Person details',
                'rows' => [[
                    'id' => $person->id,
                    'name' => $person->name,
                    'email' => $person->email,
                    'phone' => $person->phone,
                    'address_line1' => $person->address_line1,
                    'address_line2' => $person->address_line2,
                    'town_city' => $person->town_city,
                    'county' => $person->county,
                    'postcode' => $person->postcode,
                    'category' => $person->category?->value,
                    'flags' => is_array($person->flags) ? implode('|', $person->flags) : '',
                    'notes' => $person->notes,
                    'banned' => $person->banned ? 'yes' : 'no',
                    'homechecked' => $person->homechecked ? 'yes' : 'no',
                ]],
            ],
            'applications' => [
                'label' => 'Applications',
                'rows' => Application::query()->where('person_id', $person->id)->get()->map(fn ($a) => $a->toArray())->all(),
            ],
            'waiting_list' => [
                'label' => 'Waiting list',
                'rows' => WaitingListEntry::query()->where('person_id', $person->id)->get()->map(fn ($e) => $e->toArray())->all(),
            ],
            'movements' => [
                'label' => 'Movements',
                'rows' => Movement::query()->where('person_id', $person->id)->get()->map(fn ($m) => $m->toArray())->all(),
            ],
            'documents' => [
                'label' => 'Documents',
                'rows' => Document::query()->where('person_id', $person->id)->get()->map(fn ($d) => [
                    'id' => $d->id,
                    'title' => $d->title,
                    'created_at' => $d->created_at?->toDateTimeString(),
                ])->all(),
            ],
        ];
    }

    public function buildZip(SubjectAccessRequest $sar): string
    {
        $person = $sar->person()->firstOrFail();
        $withheld = $sar->withholds()->pluck('item_key')->all();
        $inventory = $this->inventory($person);

        $dir = storage_path('app/sar/'.$sar->id);
        File::ensureDirectoryExists($dir);
        $zipPath = $dir.'/subject-access-'.$sar->id.'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the SAR ZIP.');
        }

        $cover = $this->coverSheet($person, $sar);
        $zip->addFromString('00-cover-sheet.txt', $cover);

        $manifest = [];
        foreach ($inventory as $key => $section) {
            if (in_array($key, $withheld, true)) {
                $manifest[] = $key.' — WITHHELD';

                continue;
            }
            $rows = $section['rows'];
            if ($rows === []) {
                $manifest[] = $key.' — empty';

                continue;
            }
            $headers = array_keys($rows[0]);
            $csvRows = array_map(static fn (array $row): array => array_map(
                static fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v),
                array_values($row),
            ), $rows);
            $zip->addFromString($key.'.csv', Csv::make($headers, $csvRows));
            $zip->addFromString($key.'.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $manifest[] = $key.' — '.count($rows).' row(s)';
        }

        if ($sar->withholds->isNotEmpty()) {
            $wRows = $sar->withholds->map(fn ($w) => [
                'item_key' => $w->item_key,
                'item_label' => $w->item_label,
                'reason' => $w->reason,
                'notes' => $w->notes,
            ])->all();
            $zip->addFromString('withheld.csv', Csv::make(array_keys($wRows[0]), array_map('array_values', $wRows)));
        }

        $zip->addFromString('manifest.txt', implode("\n", $manifest)."\n");
        $zip->close();

        $sar->forceFill([
            'export_path' => 'sar/'.$sar->id.'/subject-access-'.$sar->id.'.zip',
            'sent_on' => now()->toDateString(),
        ])->save();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'auditable_type' => Person::class,
            'auditable_id' => $person->id,
            'action' => 'sar_export',
            'old_values' => null,
            'new_values' => ['subject_access_request_id' => $sar->id],
            'created_at' => now(),
        ]);

        return $zipPath;
    }

    private function coverSheet(Person $person, SubjectAccessRequest $sar): string
    {
        $org = config('app.name');

        return implode("\n", [
            'Subject access request — Article 15 UK GDPR',
            'Organisation: '.$org,
            'Person ID: '.$person->id,
            'SAR ID: '.$sar->id,
            'Received: '.optional($sar->received_on)->toDateString(),
            'Due: '.optional($sar->due_on)->toDateString(),
            '',
            'Purposes: shelter operations (animal care, adoption, compliance, finance, safety).',
            'Recipients: APES staff with access rights; regulators when legally required.',
            'Retention: see the APES data-protection guide (legal holds and wildlife records).',
            'Rights: access, rectification, erasure (subject to legal holds), restriction, complaint.',
            'Source: data you provided and records APES created while dealing with you.',
            'Complaint: contact APES, or the Information Commissioner\'s Office (ico.org.uk).',
            '',
            'This export is electronic. Items withheld are listed in withheld.csv with a reason.',
        ])."\n";
    }
}
