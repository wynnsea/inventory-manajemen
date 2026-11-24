<?php

namespace App\View\Composers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\RestockOrder;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class NavigationComposer
{
    /**
     * Share the "last updated" indicator and order menu counts with the application layout.
     */
    public function compose(View $view): void
    {
        $view->with([
            'lastUpdatedAt' => self::latestChangeAt(),
            'needsOrderCount' => Item::needsRestock()->count(),
            'activeOrdersCount' => RestockOrder::ordered()->count(),
        ]);
    }

    /**
     * Resolve the latest change timestamp across items, restock orders and activity logs.
     */
    public static function latestChangeAt(): ?CarbonInterface
    {
        $latestTimestamp = collect([
            Item::max('updated_at'),
            RestockOrder::max('updated_at'),
            ActivityLog::max('created_at'),
        ])->filter()->max();

        return $latestTimestamp ? Carbon::parse($latestTimestamp) : null;
    }
}
