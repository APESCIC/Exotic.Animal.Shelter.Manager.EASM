<?php

namespace App\Models;

use App\Enums\AnimalSex;
use App\Enums\CitesAnnex;
use App\Enums\CitesCertificateType;
use App\Enums\MovementType;
use App\Enums\WildlifeSource;
use App\Models\Concerns\RecordsAudit;
use App\Support\WildlifeTrade;
use Carbon\CarbonInterface;
use Database\Factories\AnimalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Animal extends Model
{
    /** @use HasFactory<AnimalFactory> */
    use HasFactory;

    use RecordsAudit;

    /**
     * @var list<string>
     */
    private const NOT_LISTED_VALUES = ['none', 'no', 'n/a', 'na', 'not listed', 'non-cites', '-'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'species',
        'breed_type',
        'sex',
        'date_of_birth',
        'age_years',
        'colour',
        'body_covering',
        'subspecies_or_population',
        'wildlife_source',
        'hybrid_generation',
        'identifying_code',
        'microchip_or_ring',
        'flags',
        'location',
        'bonded_animals',
        'entry_reason',
        'non_shelter',
        'is_adoptable',
        'deceased_at',
        'death_reason',
        'enclosure_id',
        'cites',
        'cites_annex',
        'cites_exempt_annex_x',
        'cites_exemption_note',
        'dwa',
        'primary_photo_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sex' => AnimalSex::class,
            'cites_annex' => CitesAnnex::class,
            'cites_exempt_annex_x' => 'boolean',
            'date_of_birth' => 'date',
            'deceased_at' => 'date',
            'non_shelter' => 'boolean',
            'is_adoptable' => 'boolean',
            'age_years' => 'integer',
            'flags' => 'array',
            'wildlife_source' => WildlifeSource::class,
        ];
    }

    /**
     * Flags for display, search helpers and documents (comma-separated names).
     */
    public function flagsLabel(): string
    {
        $flags = $this->flags;

        if (! is_array($flags) || $flags === []) {
            return '';
        }

        return implode(', ', $flags);
    }

    /**
     * Public listing: staff opted in, not deceased, not a non-shelter record.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeAdoptable(Builder $query): Builder
    {
        return $query
            ->where('is_adoptable', true)
            ->whereNull('deceased_at')
            ->where('non_shelter', false);
    }

    public function isPubliclyAdoptable(): bool
    {
        return $this->is_adoptable
            && $this->deceased_at === null
            && ! $this->non_shelter;
    }

    /**
     * @return BelongsTo<Enclosure, $this>
     */
    public function enclosure(): BelongsTo
    {
        return $this->belongsTo(Enclosure::class);
    }

    /**
     * @return BelongsToMany<DwaLicence, $this>
     */
    public function dwaLicences(): BelongsToMany
    {
        return $this->belongsToMany(DwaLicence::class)->withTimestamps()->orderBy('expires_on');
    }

    /**
     * @return HasMany<CitesCertificate, $this>
     */
    public function citesCertificates(): HasMany
    {
        return $this->hasMany(CitesCertificate::class)->orderByDesc('issued_on')->orderByDesc('id');
    }

    /**
     * @return HasMany<Movement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class)->orderByDesc('moved_at')->orderByDesc('id');
    }

    /**
     * @return HasOne<Movement, $this>
     */
    public function latestMovement(): HasOne
    {
        return $this->hasOne(Movement::class)->ofMany(['moved_at' => 'max', 'id' => 'max']);
    }

    public function currentMovementType(): ?MovementType
    {
        return $this->latestMovement?->type;
    }

    public function isInQuarantine(): bool
    {
        return $this->deceased_at === null
            && $this->currentMovementType() === MovementType::Quarantine;
    }

    /**
     * Living animals whose most recent movement is quarantine.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeInQuarantine(Builder $query): Builder
    {
        return $query
            ->whereNull('deceased_at')
            ->whereHas('latestMovement', function (Builder $movement): void {
                $movement->where('type', MovementType::Quarantine->value);
            });
    }

    /**
     * Living shelter animals that have not been adopted, reclaimed or transferred out.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeInCare(Builder $query): Builder
    {
        return $query
            ->whereNull('deceased_at')
            ->where('non_shelter', false)
            ->whereDoesntHave('latestMovement', function (Builder $movement): void {
                $movement->whereIn('type', MovementType::departureValues());
            });
    }

    /**
     * Living animals with a medical record due before today and not yet given.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeWithOverdueMedical(Builder $query): Builder
    {
        return $query
            ->whereNull('deceased_at')
            ->whereHas('medicalRecords', function (Builder $records): void {
                $records->overdue();
            });
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeCitesListed(Builder $query): Builder
    {
        return $query->inCare()->where(function (Builder $inner): void {
            $inner->whereIn('cites_annex', CitesAnnex::listedValues())
                ->orWhere(fn (Builder $reference) => $this->whereListed($reference, 'cites'));
        });
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeDwaListed(Builder $query): Builder
    {
        return $this->whereListed($query->inCare(), 'dwa');
    }

    /**
     * Annex A animals in care with no Article 10 certificate on file, other than
     * captive-bred animals staff have marked exempt under Annex X.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeMissingArticleTen(Builder $query): Builder
    {
        return $query
            ->inCare()
            ->where('cites_exempt_annex_x', false)
            ->where(function (Builder $annex): void {
                $annex->where('cites_annex', CitesAnnex::A->value)
                    ->orWhere(function (Builder $presumed): void {
                        $presumed
                            ->where(function (Builder $blank): void {
                                $blank->whereNull('subspecies_or_population')
                                    ->orWhere('subspecies_or_population', '');
                            })
                            ->whereIn('species', WildlifeTrade::splitListedSpeciesNames());
                    });
            })
            ->whereDoesntHave('citesCertificates', function (Builder $certificates): void {
                $certificates->where('type', CitesCertificateType::Article10->value)
                    ->orWhere(function (Builder $permit): void {
                        $permit->where('type', CitesCertificateType::ExportPermit->value)
                            ->whereDate('issued_on', '<=', today())
                            ->whereDate('issued_on', '>=', today()->subMonthsNoOverflow(CitesCertificate::EXPORT_PERMIT_COVER_MONTHS));
                    });
            });
    }

    /**
     * Animals with an Annex, a CITES reference or a certificate on file.
     *
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeOnCitesRegister(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->whereIn('cites_annex', CitesAnnex::listedValues())
                ->orHas('citesCertificates')
                ->orWhere(fn (Builder $reference) => $this->whereListed($reference, 'cites'));
        });
    }

    public function isMissingArticleTen(): bool
    {
        return WildlifeTrade::isEffectivelyAnnexA($this)
            && ! $this->isAnnexXExempt()
            && ! $this->citesCertificates->contains('type', CitesCertificateType::Article10)
            && $this->articleTenCoverUntil() === null;
    }

    public function isPresumedAnnexA(): bool
    {
        return WildlifeTrade::isPresumedAnnexA($this);
    }

    public function suggestedDwaDisplay(): ?string
    {
        return WildlifeTrade::suggestedDwaDisplay($this->species, $this->hybrid_generation);
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeWithCurrentDiet(Builder $query, ?string $dietName): Builder
    {
        $dietName = trim((string) $dietName);
        if ($dietName === '') {
            return $query;
        }

        return $query->whereHas('diets', function (Builder $diets) use ($dietName): void {
            $diets->where('name', $dietName)->whereNull('ended_on');
        });
    }

    /**
     * When a recent export permit currently stands in for Article 10, the last day it does.
     */
    public function articleTenCoverUntil(): ?CarbonInterface
    {
        return $this->citesCertificates
            ->filter(fn (CitesCertificate $certificate): bool => $certificate->coversArticleTenOn(today()))
            ->map(fn (CitesCertificate $certificate): CarbonInterface => $certificate->articleTenCoverEndsOn())
            ->sortDesc()
            ->first();
    }

    public function isAnnexXExempt(): bool
    {
        return $this->cites_annex === CitesAnnex::A && $this->cites_exempt_annex_x;
    }

    public function hasCitesListing(): bool
    {
        return $this->cites_annex?->isListed() || self::isListedValue($this->cites);
    }

    public function citesSummary(): string
    {
        return implode(' · ', array_filter([
            $this->cites_annex?->isListed() ? $this->cites_annex->label() : null,
            self::isListedValue($this->cites) ? $this->cites : null,
        ]));
    }

    public function hasDwaListing(): bool
    {
        return self::isListedValue($this->dwa);
    }

    /**
     * CITES and DWA are free text, so staff may type a negative instead of leaving them blank.
     */
    private static function isListedValue(?string $value): bool
    {
        $normalised = strtolower(trim((string) $value));

        return $normalised !== '' && ! in_array($normalised, self::NOT_LISTED_VALUES, true);
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    private function whereListed(Builder $query, string $column): Builder
    {
        $placeholders = implode(', ', array_fill(0, count(self::NOT_LISTED_VALUES), '?'));

        return $query
            ->whereNotNull($column)
            ->whereRaw("lower(trim({$column})) != ''")
            ->whereRaw("lower(trim({$column})) not in ({$placeholders})", self::NOT_LISTED_VALUES);
    }

    /**
     * @return HasMany<MedicalRecord, $this>
     */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class)
            ->orderByDesc('due_on')
            ->orderByDesc('given_on')
            ->orderByDesc('id');
    }

    /**
     * @return HasMany<Diet, $this>
     */
    public function diets(): HasMany
    {
        return $this->hasMany(Diet::class)->orderByDesc('started_on')->orderByDesc('id');
    }

    /**
     * @return HasMany<AnimalObservation, $this>
     */
    public function observations(): HasMany
    {
        return $this->hasMany(AnimalObservation::class)->orderByDesc('observed_on')->orderByDesc('id');
    }

    /**
     * @return HasMany<DiaryTask, $this>
     */
    public function diaryTasks(): HasMany
    {
        return $this->hasMany(DiaryTask::class)
            ->orderByRaw('completed_at is not null')
            ->orderByRaw('due_on is null')
            ->orderBy('due_on')
            ->orderByDesc('id');
    }

    /**
     * @return HasMany<AnimalMedia, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(AnimalMedia::class)->orderByDesc('id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderByDesc('id');
    }

    /**
     * @return HasMany<Sponsorship, $this>
     */
    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class)->orderByDesc('starts_on')->orderByDesc('id');
    }

    /**
     * @return HasMany<CustomFieldValue, $this>
     */
    public function customFieldValues(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    public function primaryPhotoUrl(): ?string
    {
        if ($this->primary_photo_path === null || $this->primary_photo_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->primary_photo_path);
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $inner) use ($like): void {
            $inner->where('name', 'like', $like)
                ->orWhere('species', 'like', $like)
                ->orWhere('breed_type', 'like', $like)
                ->orWhere('identifying_code', 'like', $like)
                ->orWhere('location', 'like', $like)
                ->orWhere('colour', 'like', $like)
                ->orWhereHas('enclosure', function (Builder $enclosure) use ($like): void {
                    $enclosure->where('name', 'like', $like);
                })
                ->orWhere('cites', 'like', $like)
                ->orWhere('dwa', 'like', $like)
                ->orWhereHas('customFieldValues', function (Builder $values) use ($like): void {
                    $values->where('value', 'like', $like);
                });
        });
    }

    /**
     * @param  Builder<Animal>  $query
     * @return Builder<Animal>
     */
    public function scopeAtLocation(Builder $query, ?string $location): Builder
    {
        $location = trim((string) $location);

        if ($location === '') {
            return $query;
        }

        return $query->where('location', $location);
    }
}
