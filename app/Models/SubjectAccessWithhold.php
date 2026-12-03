<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectAccessWithhold extends Model
{
    public const REASONS = [
        'third_party' => 'Third-party data (DPA 2018 Sch 2 para 16)',
        'privilege' => 'Legal privilege (DPA 2018 Sch 2 para 19)',
        'unfounded_or_excessive' => 'Manifestly unfounded or excessive',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_access_request_id',
        'item_key',
        'item_label',
        'reason',
        'notes',
    ];

    /**
     * @return BelongsTo<SubjectAccessRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(SubjectAccessRequest::class, 'subject_access_request_id');
    }
}
