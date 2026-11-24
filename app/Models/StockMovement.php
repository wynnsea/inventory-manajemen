<?php

namespace App\Models;

use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stock change (in or out); feeds the 7-day stock chart on the dashboard.
 */
#[Fillable([
    'item_id',
    'item_name',
    'unit',
    'user_id',
    'user_name',
    'restock_order_id',
    'type',
    'quantity',
    'stock_before',
    'stock_after',
    'note',
])]
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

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
        ];
    }

    /**
     * Record a stock change for an item that has already been saved with its new stock.
     */
    public static function record(Item $item, User $user, string $type, int $quantity, int $stockBefore, ?string $note = null, ?RestockOrder $restockOrder = null): self
    {
        return self::create([
            'item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => $item->unit,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'restock_order_id' => $restockOrder?->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $item->ready_stock,
            'note' => filled($note) ? $note : null,
        ]);
    }

    /**
     * Get the item that moved.
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
