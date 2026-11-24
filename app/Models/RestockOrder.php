<?php

namespace App\Models;

use Database\Factories\RestockOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'qty_ordered', 'unit_price', 'order_date', 'status', 'ordered_by', 'received_by', 'received_at', 'receipt_photo_path'])]
class RestockOrder extends Model
{
    /** @use HasFactory<RestockOrderFactory> */
    use HasFactory;

    public const STATUS_ORDERED = 'ordered';

    public const STATUS_RECEIVED = 'received';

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
            'unit_price' => 'integer',
            'order_date' => 'date',
            'received_at' => 'datetime',
        ];
    }

    /**
     * Get the ordered item.
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get the admin who placed the order.
     *
     * @return BelongsTo<User, $this>
     */
    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    /**
     * Get the user who confirmed the arrival.
     *
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Scope a query to orders that have not arrived yet.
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
     * Scope a query to orders that already arrived.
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
     * Order total (quantity × unit price), or null when the order has no price.
     */
    public function totalPrice(): ?int
    {
        return $this->unit_price === null ? null : $this->qty_ordered * $this->unit_price;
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
}
