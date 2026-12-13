<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'receipt_number', 'invoice_id', 'beneficiary_id', 'campus_id', 'paid_at', 'amount',
    'payment_method', 'payment_reference', 'notes', 'evidence_path', 'evidence_original_name',
    'evidence_mime_type', 'evidence_size', 'status', 'reversal_reason', 'reversed_at',
    'reversed_by', 'created_by', 'updated_by',
])]
class Payment extends Model
{
    public const STATUS_RECORDED = 'Recorded';

    public const STATUS_REVERSED = 'Reversed';

    /** @use HasFactory<PaymentFactory> */
    use BelongsToCampus, HasFactory;

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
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

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function wasRecordedBy(User $user): bool
    {
        return $this->created_by !== null && (int) $this->created_by === (int) $user->getKey();
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_RECORDED);
    }

    protected static function booted(): void
    {
        static::deleting(fn (): never => throw new LogicException('Payments must be reversed, not deleted.'));
    }

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
            'reversed_at' => 'datetime',
        ];
    }
}
