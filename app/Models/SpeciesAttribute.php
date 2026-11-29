<?php

namespace App\Models;

use Database\Factories\SpeciesAttributeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpeciesAttribute extends Model
{
    /** @use HasFactory<SpeciesAttributeFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lookup_value_id',
        'scientific_name',
        'taxonomic_group',
        'cites_appendix',
        'dwa_listed',
        'gb_wtr_annex',
        'notes',
        'checked_on',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<LookupValue, $this>
     */
    public function lookupValue(): BelongsTo
    {
        return $this->belongsTo(LookupValue::class);
    }

    public function citesBadge(): string
    {
        $value = trim((string) $this->cites_appendix);

        return $value === '' || strcasecmp($value, 'none') === 0 ? 'not checked' : $value;
    }

    public function annexBadge(): string
    {
        $value = trim((string) $this->gb_wtr_annex);

        return $value === '' || strcasecmp($value, 'none') === 0 ? 'not checked' : $value;
    }

    public function dwaBadge(): string
    {
        $value = trim((string) $this->dwa_listed);

        return $value === '' ? 'not checked' : $value;
    }

    public function isSplitListedAnnex(): bool
    {
        $annex = trim((string) $this->gb_wtr_annex);

        return $annex !== ''
            && strcasecmp($annex, 'none') !== 0
            && ! preg_match('/^[ABCD]$/i', $annex);
    }

    public function singleLetterAnnex(): ?string
    {
        $annex = trim((string) $this->gb_wtr_annex);
        if (preg_match('/^[ABCD]$/i', $annex) === 1) {
            return strtoupper($annex);
        }

        return null;
    }
}
