<?php

namespace App\Models;

use App\Gdpr\SarDueDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectAccessRequest extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'person_id',
        'created_by',
        'received_on',
        'id_requested_on',
        'id_received_on',
        'fee_paid_on',
        'clarification_asked_on',
        'clarification_answered_on',
        'extension_notice_on',
        'extension_months',
        'due_on',
        'sent_on',
        'export_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'id_requested_on' => 'date',
            'id_received_on' => 'date',
            'fee_paid_on' => 'date',
            'clarification_asked_on' => 'date',
            'clarification_answered_on' => 'date',
            'extension_notice_on' => 'date',
            'due_on' => 'date',
            'sent_on' => 'date',
            'extension_months' => 'integer',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<SubjectAccessWithhold, $this>
     */
    public function withholds(): HasMany
    {
        return $this->hasMany(SubjectAccessWithhold::class);
    }

    public function recalculateDueOn(): void
    {
        $this->due_on = SarDueDate::calculate($this)->toDateString();
        $this->save();
    }

    public function canExtend(): bool
    {
        return SarDueDate::canExtend($this);
    }
}
