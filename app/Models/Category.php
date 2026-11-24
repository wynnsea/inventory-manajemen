<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Get the items belonging to this category.
     *
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->whereNull('archived_at');
    }

    /**
     * Get the items in this category that need to be restocked (low/out of stock or manually flagged, not yet ordered).
     *
     * @return HasMany<Item, $this>
     */
    public function itemsNeedingRestock(): HasMany
    {
        return $this->items()->needsRestock();
    }
}
