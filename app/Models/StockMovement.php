<?php

namespace App\Models;

use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'item_id',
    'item_name',
    'unit',
    'user_id',
    'user_name',
    'restock_order_id',
    'returned_from_id',
    'type',
    'source',
    'quantity',
    'expires_at',
    'expiry_cleared_at',
    'expiry_cleared_by',
    'unit_price',
    'stock_before',
    'stock_after',
    'note',
    'receipt_photo_path',
    'receipt_note',
    'voided_at',
    'voided_by',
    'void_reason',
])]
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_ORDER = 'order';

    public const SOURCE_RETURN = 'return';

    public const SOURCE_OPNAME = 'opname';

    public const SOURCE_INITIAL = 'initial';

    public const SOURCE_WASTE = 'waste';

    /** @var list<string> */
    public const OUTLET_PRESETS = [
        'Coffee Bar Lobby',
        'Room Service',
        'Minibar Kamar',
        'Breakfast Buffet',
        'Banquet & Meeting',
    ];

    /** @var list<string> */
    public const WASTE_PRESETS = [
        'Kedaluwarsa',
        'Kemasan Rusak / Pecah',
        'Tumpah / Kontaminasi',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'voided_at' => 'datetime',
            'expires_at' => 'date',
            'expiry_cleared_at' => 'datetime',
            'unit_price' => 'integer',
        ];
    }

    /**
     * Record a stock change of an item that has already been saved with its new ready_stock.
     */
    public static function record(Item $item, User $user, string $type, int $quantity, int $stockBefore, ?string $note = null, ?RestockOrder $restockOrder = null, string $source = self::SOURCE_MANUAL): self
    {
        return self::create([
            'item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => $item->unit,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'restock_order_id' => $restockOrder?->id,
            'type' => $type,
            'source' => $restockOrder ? self::SOURCE_ORDER : $source,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $item->ready_stock,
            'note' => filled($note) ? $note : null,
        ]);
    }

    /**
     * Get the item that moved (if still existing).
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get the user who recorded the movement (if still existing).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the restock order this movement came from, for order arrivals.
     *
     * @return BelongsTo<RestockOrder, $this>
     */
    public function restockOrder(): BelongsTo
    {
        return $this->belongsTo(RestockOrder::class);
    }

    /**
     * Determine whether the movement added stock.
     */
    public function isIn(): bool
    {
        return $this->type === self::TYPE_IN;
    }

    /**
     * Get the user who voided this movement.
     *
     * @return BelongsTo<User, $this>
     */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * Get the stock-out movement this stock-in returns goods for.
     *
     * @return BelongsTo<StockMovement, $this>
     */
    public function returnedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'returned_from_id');
    }

    /**
     * Get the stock-in movements that returned goods taken by this movement.
     *
     * @return HasMany<StockMovement, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(self::class, 'returned_from_id');
    }

    /**
     * Scope a query to movements that still count (not voided).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function counted(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    /**
     * Determine whether the movement was voided as a mistake.
     */
    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Determine whether the user may correct this movement: admins any, staff only their own from today.
     */
    public function isCorrectableBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStaff()
            && $this->user_id === $user->id
            && $this->created_at?->isToday() === true;
    }

    /**
     * Human label for where the movement came from.
     */
    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_ORDER => 'Masuk dari order',
            self::SOURCE_RETURN => 'Pengembalian',
            self::SOURCE_OPNAME => 'Penyesuaian opname',
            self::SOURCE_INITIAL => 'Stok awal',
            self::SOURCE_WASTE => 'Rusak / Kedaluwarsa',
            default => $this->isIn() ? 'Stok masuk' : 'Stok keluar',
        };
    }

    /**
     * Days until this batch expires (negative when already expired), or null without an expiry date.
     */
    public function daysUntilExpiry(): ?int
    {
        return $this->expires_at === null ? null : (int) today()->diffInDays($this->expires_at->startOfDay(), absolute: false);
    }

    /**
     * Human label for the expiry, e.g. "3 hari lagi", "Hari ini", "Sudah kedaluwarsa 2 hari".
     */
    public function expiryLabel(): ?string
    {
        $days = $this->daysUntilExpiry();

        return match (true) {
            $days === null => null,
            $days < 0 => 'Sudah kedaluwarsa '.abs($days).' hari',
            $days === 0 => 'Kedaluwarsa hari ini',
            default => "{$days} hari lagi",
        };
    }
}
