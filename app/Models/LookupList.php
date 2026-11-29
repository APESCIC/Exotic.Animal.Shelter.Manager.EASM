<?php

namespace App\Models;

use Database\Factories\LookupListFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LookupList extends Model
{
    /** @use HasFactory<LookupListFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'name',
        'description',
        'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LookupValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(LookupValue::class);
    }

    /**
     * @return HasMany<LookupValue, $this>
     */
    public function activeValues(): HasMany
    {
        return $this->values()->where('active', true)->orderBy('sort_order')->orderBy('name');
    }

    public static function key(string $key): ?self
    {
        return static::query()->where('key', $key)->first();
    }

    /**
     * The list key column shares its name with the static finder; read it from attributes.
     */
    public function getAttribute($key)
    {
        if ($key === 'key') {
            return $this->attributes['key'] ?? null;
        }

        return parent::getAttribute($key);
    }
}
