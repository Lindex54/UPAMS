<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use Database\Factories\AssetAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'beneficiary_id', 'asset_id', 'campus_id', 'allocated_acres',
    'allocated_at', 'due_at', 'returned_at', 'status', 'purpose', 'terms',
    'image_path', 'created_by', 'updated_by',
])]
class AssetAllocation extends Model
{
    public const STATUS_ACTIVE = 'Active';

    public const STATUS_RETURNED = 'Returned';

    public const STATUS_CANCELLED = 'Cancelled';

    /** @use HasFactory<AssetAllocationFactory> */
    use BelongsToCampus, HasFactory;

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    protected function casts(): array
    {
        return [
            'allocated_acres' => 'decimal:4',
            'allocated_at' => 'date',
            'due_at' => 'date',
            'returned_at' => 'date',
        ];
    }
}
