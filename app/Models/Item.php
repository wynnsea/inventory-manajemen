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

#[Fillable(['category_id', 'name', 'unit', 'ready_stock', 'min_stock', 'needs_manual_order', 'updated_by'])]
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
        ];
    }

    /**
     * Get the category this item belongs to.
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
     * Get all restock orders for this item.
     *
     * @return HasMany<RestockOrder, $this>
     */
    public function restockOrders(): HasMany
    {
        return $this->hasMany(RestockOrder::class);
    }

    /**
     * Get the restock orders that have not arrived yet.
     *
     * @return HasMany<RestockOrder, $this>
     */
    public function activeRestockOrders(): HasMany
    {
        return $this->hasMany(RestockOrder::class)->where('status', RestockOrder::STATUS_ORDERED);
    }

    /**
     * Scope a query to items that still have stock.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function readyStock(Builder $query): Builder
    {
        return $query->where('ready_stock', '>', 0);
    }

    /**
     * Scope a query to items that ran out of stock.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function outOfStock(Builder $query): Builder
    {
        return $query->where('ready_stock', '<=', 0);
    }

    /**
     * Scope a query to items that must be ordered: at or below minimum stock (or flagged), with no order running.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function needsRestock(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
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
     * Determine whether the item is at or below its minimum stock.
     */
    public function isLowStock(): bool
    {
        return $this->ready_stock <= $this->min_stock;
    }

    /**
     * Determine whether the item has an order that has not arrived yet.
     */
    public function hasActiveOrder(): bool
    {
        if ($this->relationLoaded('activeRestockOrders')) {
            return $this->activeRestockOrders->isNotEmpty();
        }

        return $this->activeRestockOrders()->exists();
    }

    /**
     * Total quantity currently on order.
     */
    public function activeOrderQty(): int
    {
        if ($this->relationLoaded('activeRestockOrders')) {
            return (int) $this->activeRestockOrders->sum('qty_ordered');
        }

        return (int) $this->activeRestockOrders()->sum('qty_ordered');
    }

    /**
     * Determine whether the item must be ordered (low or flagged, and no order running).
     */
    public function needsOrder(): bool
    {
        return ($this->isLowStock() || $this->needs_manual_order) && ! $this->hasActiveOrder();
    }

    /**
     * Suggested order quantity: enough to reach twice the minimum stock.
     */
    public function suggestedOrderQty(): int
    {
        return max(1, ($this->min_stock * 2) - $this->ready_stock);
    }
}
