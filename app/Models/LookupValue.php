<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Database\Factories\LookupValueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LookupValue extends Model
{
    /** @use HasFactory<LookupValueFactory> */
    use HasFactory;

    use RecordsAudit;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'lookup_list_id',
        'name',
        'description',
        'sort_order',
        'active',
        'applies_to_species_value_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<LookupList, $this>
     */
    public function list(): BelongsTo
    {
        return $this->belongsTo(LookupList::class, 'lookup_list_id');
    }

    /**
     * @return HasOne<SpeciesAttribute, $this>
     */
    public function speciesAttribute(): HasOne
    {
        return $this->hasOne(SpeciesAttribute::class);
    }

    /**
     * For breed/morph values: the species this applies to (null = any species).
     *
     * @return BelongsTo<LookupValue, $this>
     */
    public function appliesToSpecies(): BelongsTo
    {
        return $this->belongsTo(self::class, 'applies_to_species_value_id');
    }

    /**
     * @param  Builder<LookupValue>  $query
     * @return Builder<LookupValue>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * @param  Builder<LookupValue>  $query
     * @return Builder<LookupValue>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
