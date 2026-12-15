<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use Database\Factories\AgreementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'title', 'agreement_type', 'beneficiary_party', 'asset_property',
    'campus_id', 'org_unit_id', 'status', 'starts_at', 'expires_at', 'consideration_fee',
    'approval_route', 'renewal_notice_period', 'agreement_terms', 'responsible_unit',
    'record_owner', 'administrative_notes', 'created_by', 'updated_by',
])]
class Agreement extends Model
{
    public const STATUS_DRAFT = 'Draft';

    public const STATUSES = ['Draft', 'Awaiting Approval', 'Active', 'Renewal Due', 'Terminated'];

    /** @use HasFactory<AgreementFactory> */
    use BelongsToCampus, HasFactory;

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'expires_at' => 'date'];
    }
}
