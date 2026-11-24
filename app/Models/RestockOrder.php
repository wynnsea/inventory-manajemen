<?php

namespace App\Models;

use Database\Factories\RestockOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['item_id', 'supplier_name', 'receipt_photo_path', 'receipt_note', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'qty_ordered', 'qty_received', 'unit_price', 'order_date', 'expected_date', 'status', 'ordered_by', 'received_by', 'received_at'])]
class RestockOrder extends Model
{
    /** @use HasFactory<RestockOrderFactory> */
    use HasFactory;

    public const STATUS_ORDERED = 'ordered';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_ORDERED,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_ordered' => 'integer',
            'qty_received' => 'integer',
            'unit_price' => 'integer',
            'order_date' => 'date',
            'expected_date' => 'date',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the item associated with the restock order.
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get the admin user who created the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    /**
     * Get the admin user who confirmed receiving the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Scope a query to only include active orders (`status === 'ordered'`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ORDERED);
    }

    /**
     * Scope a query to only include received orders (`status === 'received'`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function received(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_RECEIVED);
    }

    /**
     * Get the order total (quantity × unit price), or null when the order has no price yet.
     */
    public function totalPrice(): ?int
    {
        return $this->unit_price === null ? null : $this->countedQty() * $this->unit_price;
    }

    /**
     * Format a rupiah amount the Indonesian way, e.g. "Rp 1.140.000".
     */
    public static function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Describe how long ago the order date was in whole days ("Hari ini", "Kemarin", "3 hari lalu").
     */
    public function orderDateLabel(): string
    {
        $daysAgo = (int) $this->order_date->copy()->startOfDay()->diffInDays(today()->startOfDay(), absolute: true);

        return match (true) {
            $daysAgo === 0 => 'Hari ini',
            $daysAgo === 1 => 'Kemarin',
            $daysAgo < 7 => "{$daysAgo} hari lalu",
            default => $this->order_date->diffForHumans(),
        };
    }

    /**
     * Get the admin user who cancelled the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Determine whether the order is still open and past its expected arrival date.
     */
    public function isLate(): bool
    {
        return $this->status === self::STATUS_ORDERED
            && $this->expected_date !== null
            && $this->expected_date->startOfDay()->lt(today());
    }

    /**
     * Whole days past the expected arrival date (0 when not late).
     */
    public function daysLate(): int
    {
        return $this->isLate() ? (int) $this->expected_date->startOfDay()->diffInDays(today(), absolute: true) : 0;
    }

    /**
     * Scope a query to active orders past their expected arrival date.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function late(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ORDERED)->whereNotNull('expected_date')->whereDate('expected_date', '<', today());
    }

    /**
     * Deliveries received for this order, oldest first (voided ones excluded).
     *
     * @return HasMany<StockMovement, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(StockMovement::class)->whereNull('voided_at')->orderBy('id');
    }

    /**
     * Quantity still expected from the supplier.
     */
    public function remainingQty(): int
    {
        return max(0, $this->qty_ordered - $this->qty_received);
    }

    /**
     * Determine whether some, but not all, of the order has arrived.
     */
    public function isPartiallyReceived(): bool
    {
        return $this->status === self::STATUS_ORDERED && $this->qty_received > 0;
    }

    /**
     * Quantity that counts towards totals: everything for live and received orders, only what arrived for cancelled ones.
     */
    public function countedQty(): int
    {
        return $this->status === self::STATUS_CANCELLED ? $this->qty_received : $this->qty_ordered;
    }
}
