<?php

namespace App\Models;

use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'sku',
    'category_id',
    'supplier_id',
    'name',
    'unit',
    'ready_stock',
    'min_stock',
    'default_unit_price',
    'storage_location',
    'notes',
    'needs_manual_order',
    'archived_at',
    'updated_by',
])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ready_stock' => 0,
        'min_stock' => 5,
        'needs_manual_order' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ready_stock' => 'integer',
            'min_stock' => 'integer',
            'needs_manual_order' => 'boolean',
            'default_unit_price' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Get the supplier that delivers this item.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the master category for this item.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the user who last updated this item.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get all activity logs for this item.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Get all restock orders for this item.
     *
     * @return HasMany<RestockOrder, $this>
     */
    public function restockOrders(): HasMany
    {
        return $this->hasMany(RestockOrder::class);
    }

    /**
     * Get active (currently ordered) restock orders for this item.
     *
     * @return HasMany<RestockOrder, $this>
     */
    public function activeRestockOrders(): HasMany
    {
        return $this->hasMany(RestockOrder::class)->where('status', RestockOrder::STATUS_ORDERED);
    }

    public const USAGE_WINDOW_DAYS = 30;

    public const ORDER_COVERAGE_DAYS = 14;

    /**
     * Scope a query to add the quantity really consumed (stock taken, not voided, not opname) in the usage window.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function withDailyUsage(Builder $query): Builder
    {
        $usage = StockMovement::query()
            ->selectRaw('coalesce(sum(quantity), 0)')
            ->whereColumn('stock_movements.item_id', 'items.id')
            ->where('type', StockMovement::TYPE_OUT)
            ->where('source', StockMovement::SOURCE_MANUAL)
            ->whereNull('voided_at')
            ->where('created_at', '>=', now()->subDays(self::USAGE_WINDOW_DAYS));

        return $query
            ->select($query->getQuery()->columns ?? ['items.*'])
            ->selectSub($usage, 'usage_in_window');
    }

    /**
     * Scope a query to items that are still in use.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope a query to archived items.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function archived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Scope a query to only include items with available stock (> 0).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function readyStock(Builder $query): Builder
    {
        return $query->whereNull('archived_at')->where('ready_stock', '>', 0);
    }

    /**
     * Scope a query to only include out-of-stock items (== 0).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function outOfStock(Builder $query): Builder
    {
        return $query->whereNull('archived_at')->where('ready_stock', '<=', 0);
    }

    /**
     * Scope a query to only include items that need to be ordered (low/out of stock or manually flagged, and not yet ordered).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function needsRestock(Builder $query): Builder
    {
        return $query->whereNull('archived_at')->where(function (Builder $q): void {
            $q->whereColumn('ready_stock', '<=', 'min_stock')
                ->orWhere('needs_manual_order', true);
        })->whereDoesntHave('activeRestockOrders');
    }

    /**
     * Determine whether the item is out of stock.
     */
    public function isOutOfStock(): bool
    {
        return $this->ready_stock <= 0;
    }

    /**
     * Determine whether the item is at or below minimum stock.
     */
    public function isLowStock(): bool
    {
        return $this->ready_stock <= $this->min_stock;
    }

    /**
     * Determine whether the item has an active restock order.
     */
    public function hasActiveOrder(): bool
    {
        if ($this->relationLoaded('activeRestockOrders')) {
            return $this->activeRestockOrders->isNotEmpty();
        }

        return $this->activeRestockOrders()->exists();
    }

    /**
     * Get the total quantity currently on order for this item.
     */
    public function activeOrderQty(): int
    {
        if ($this->relationLoaded('activeRestockOrders')) {
            return (int) $this->activeRestockOrders->sum(fn (RestockOrder $order): int => $order->remainingQty());
        }

        return (int) $this->activeRestockOrders()->selectRaw('coalesce(sum(qty_ordered - qty_received), 0) as remaining')->value('remaining');
    }

    /**
     * Determine whether this item needs to be ordered (low stock or manual flag) and has no active order yet.
     */
    public function needsOrder(): bool
    {
        return ($this->ready_stock <= $this->min_stock || $this->needs_manual_order) && ! $this->hasActiveOrder();
    }

    /**
     * Determine whether this item is below minimum stock or manually flagged for ordering.
     */
    public function requiresAttention(): bool
    {
        return $this->ready_stock <= $this->min_stock || $this->needs_manual_order;
    }

    /**
     * Determine whether the item has been archived.
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Determine whether the item has positive stock on hand but zero real usage over the 30-day window (dead/slow stock).
     */
    public function isPassive(): bool
    {
        return ! $this->isArchived() && $this->ready_stock > 0 && $this->usageInWindow() === 0;
    }

    /**
     * Quantity really consumed in the usage window; loads it on demand when the scope was not applied.
     */
    public function usageInWindow(): int
    {
        if (! array_key_exists('usage_in_window', $this->attributes)) {
            $this->attributes['usage_in_window'] = (int) StockMovement::where('item_id', $this->id)
                ->where('type', StockMovement::TYPE_OUT)
                ->where('source', StockMovement::SOURCE_MANUAL)
                ->whereNull('voided_at')
                ->where('created_at', '>=', now()->subDays(self::USAGE_WINDOW_DAYS))
                ->sum('quantity');
        }

        return (int) $this->attributes['usage_in_window'];
    }

    /**
     * Average units taken per day, over the window or the item's age when it is younger.
     */
    public function averageDailyUsage(): float
    {
        $ageInDays = $this->created_at ? (int) $this->created_at->diffInDays(now(), absolute: true) : self::USAGE_WINDOW_DAYS;
        $days = max(1, min(self::USAGE_WINDOW_DAYS, $ageInDays));

        return round($this->usageInWindow() / $days, 2);
    }

    /**
     * Estimated days until the current stock is gone, or null without usage data.
     */
    public function daysUntilEmpty(): ?int
    {
        $usage = $this->averageDailyUsage();

        if ($usage <= 0 || $this->ready_stock <= 0) {
            return $usage > 0 ? 0 : null;
        }

        return (int) floor($this->ready_stock / $usage);
    }

    /**
     * Order quantity that covers the next two weeks of usage plus the minimum stock, net of stock and incoming orders.
     */
    public function recommendedOrderQty(): int
    {
        $incoming = $this->activeOrderQty();
        $usage = $this->averageDailyUsage();

        $target = $usage > 0
            ? (int) ceil($usage * self::ORDER_COVERAGE_DAYS) + $this->min_stock
            : max($this->min_stock * 2, $this->min_stock + 1);

        return max(1, $target - $this->ready_stock - $incoming);
    }

    /**
     * Short label for the forecast, e.g. "±3 hari lagi" or "Belum ada data pemakaian".
     */
    public function forecastLabel(): string
    {
        $days = $this->daysUntilEmpty();

        return match (true) {
            $days === null => 'Belum ada data pemakaian',
            $days === 0 && $this->ready_stock <= 0 => 'Habis',
            $days === 0 => 'Kurang dari 1 hari lagi',
            $days === 1 => '±1 hari lagi',
            default => "±{$days} hari lagi",
        };
    }

    /**
     * Human-readable average usage, e.g. "2/hari" or "0,5/hari".
     */
    public function usageLabel(): string
    {
        $usage = $this->averageDailyUsage();

        return ($usage == (int) $usage ? (string) (int) $usage : str_replace('.', ',', (string) $usage)).'/hari';
    }

    /**
     * Compact forecast for tight spaces, e.g. "±3 hari" or "< 1 hari".
     */
    public function shortForecastLabel(): string
    {
        $days = $this->daysUntilEmpty();

        return match (true) {
            $days === null => '-',
            $days === 0 => '< 1 hari',
            default => "±{$days} hari",
        };
    }
}
