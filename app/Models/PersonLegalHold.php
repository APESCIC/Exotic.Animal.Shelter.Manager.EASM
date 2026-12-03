<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PersonLegalHold extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'person_id',
        'hold_type',
        'reason',
        'held_name',
        'held_address',
        'held_on',
        'ends_on',
        'source_type',
        'source_id',
        'anonymised_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'ends_on' => 'date',
            'anonymised_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Person, $this>
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function isActive(): bool
    {
        return $this->anonymised_at === null;
    }

    public function anonymiseHeldFields(): void
    {
        $this->forceFill([
            'held_name' => 'Anonymised',
            'held_address' => null,
            'anonymised_at' => now(),
            'person_id' => null,
        ])->save();
    }
}
