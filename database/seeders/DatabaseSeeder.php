<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo accounts, categories, items, orders and a week of stock movements.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@inventory.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'manajemen@inventory.com'],
            [
                'name' => 'F&B Manager (Manajemen Hotel)',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MANAGEMENT,
                'email_verified_at' => now(),
            ]
        );

        $categoriesByCode = $this->seedCategories();
        $itemsByName = $this->seedItems($categoriesByCode, $admin);

        if (RestockOrder::exists() || StockMovement::exists()) {
            return;
        }

        $this->seedActiveOrders($itemsByName, $admin);
        $this->seedWeekHistory($itemsByName, $admin);
    }

    /**
     * Seed the item categories.
     *
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $masterCategories = [
            ['code' => 'COF', 'name' => 'Coffee & Espresso Bar', 'description' => 'Biji kopi arabika, espresso house blend, dan specialty coffee.'],
            ['code' => 'BEV', 'name' => 'Dairy, Syrup & Beverage Mix', 'description' => 'Susu, oat milk, sirup, dan bubuk minuman racikan.'],
            ['code' => 'MNB', 'name' => 'Tea, Tisane & Minibar Drink', 'description' => 'Teh artisan dan minuman botol untuk lounge & minibar.'],
            ['code' => 'SNK', 'name' => 'Pastry & Coffee Companion', 'description' => 'Cookies dan camilan pendamping kopi.'],
            ['code' => 'PKG', 'name' => 'Takeaway Cup & Barista Supply', 'description' => 'Paper cup, lid, dan kemasan takeaway.'],
        ];

        $categoriesByCode = [];

        foreach ($masterCategories as $categoryData) {
            $categoriesByCode[$categoryData['code']] = Category::updateOrCreate(['code' => $categoryData['code']], $categoryData);
        }

        return $categoriesByCode;
    }

    /**
     * Seed the demo items.
     *
     * @param  array<string, Category>  $categoriesByCode
     * @return array<string, Item>
     */
    private function seedItems(array $categoriesByCode, User $admin): array
    {
        $sampleItems = [
            ['COF', 'House Blend Arabika Gayo & Toraja (1 Kg)', 'pack', 16, 5, false],
            ['COF', 'Single Origin Bali Kintamani Roast Beans (500 gr)', 'pack', 2, 5, false],
            ['COF', 'Decaf Colombian Espresso Beans (500 gr)', 'pack', 0, 3, false],
            ['BEV', 'Fresh Milk Barista Full Cream 1L (Isi 12)', 'karton', 3, 6, false],
            ['BEV', 'Oat Milk Barista Edition 1L (Plant-Based)', 'karton', 0, 4, false],
            ['BEV', 'Syrup Vanilla Madagascar Gourmet 750ml', 'botol', 9, 4, true],
            ['BEV', 'Syrup Salted Caramel Cafe 750ml', 'botol', 3, 6, false],
            ['BEV', 'Pure Matcha Ceremonial Uji Powder (500 gr)', 'pack', 8, 3, false],
            ['MNB', 'Artisan Chamomile & Earl Grey Tea Tin', 'kaleng', 14, 5, false],
            ['MNB', 'Sparkling Natural Mineral Water 330ml (Minibar)', 'krat', 0, 5, true],
            ['SNK', 'Belgian Speculoos Biscoff Coffee Pack (250 pcs)', 'box', 11, 4, false],
            ['PKG', 'Hot Paper Cup Double Wall 12oz + Lid', 'slop', 22, 8, false],
        ];

        $itemsByName = [];

        foreach ($sampleItems as [$categoryCode, $name, $unit, $readyStock, $minStock, $needsManualOrder]) {
            $itemsByName[$name] = Item::updateOrCreate(
                ['name' => $name],
                [
                    'category_id' => $categoriesByCode[$categoryCode]->id,
                    'unit' => $unit,
                    'ready_stock' => $readyStock,
                    'min_stock' => $minStock,
                    'needs_manual_order' => $needsManualOrder,
                    'updated_by' => $admin->id,
                ]
            );
        }

        return $itemsByName;
    }

    /**
     * Seed two orders that have not arrived yet.
     *
     * @param  array<string, Item>  $itemsByName
     */
    private function seedActiveOrders(array $itemsByName, User $admin): void
    {
        $activeOrders = [
            ['Decaf Colombian Espresso Beans (500 gr)', 10, 165000, 2],
            ['Syrup Salted Caramel Cafe 750ml', 18, 135000, 1],
        ];

        foreach ($activeOrders as [$itemName, $quantity, $unitPrice, $daysAgo]) {
            $itemsByName[$itemName]->restockOrders()->create([
                'qty_ordered' => $quantity,
                'unit_price' => $unitPrice,
                'order_date' => now()->subDays($daysAgo)->toDateString(),
                'status' => RestockOrder::STATUS_ORDERED,
                'ordered_by' => $admin->id,
            ]);
        }
    }

    /**
     * Seed received orders and daily stock usage over the last seven days so the chart has data.
     *
     * @param  array<string, Item>  $itemsByName
     */
    private function seedWeekHistory(array $itemsByName, User $admin): void
    {
        $receivedOrders = [
            ['House Blend Arabika Gayo & Toraja (1 Kg)', 12, 285000, 6],
            ['Hot Paper Cup Double Wall 12oz + Lid', 20, 95000, 4],
            ['Artisan Chamomile & Earl Grey Tea Tin', 10, 78000, 2],
        ];

        foreach ($receivedOrders as [$itemName, $quantity, $unitPrice, $daysAgo]) {
            $item = $itemsByName[$itemName];
            $receivedAt = now()->subDays($daysAgo)->setTime(10, 15);

            $order = $item->restockOrders()->create([
                'qty_ordered' => $quantity,
                'unit_price' => $unitPrice,
                'order_date' => $receivedAt->copy()->subDays(2)->toDateString(),
                'status' => RestockOrder::STATUS_RECEIVED,
                'ordered_by' => $admin->id,
                'received_by' => $admin->id,
                'received_at' => $receivedAt,
            ]);

            $this->recordMovement($item, $admin, StockMovement::TYPE_IN, $quantity, $receivedAt, null, $order);
        }

        $dailyUsage = [
            ['House Blend Arabika Gayo & Toraja (1 Kg)', [2, 3, 1, 2, 3, 2, 1]],
            ['Fresh Milk Barista Full Cream 1L (Isi 12)', [1, 2, 1, 1, 2, 1, 1]],
            ['Hot Paper Cup Double Wall 12oz + Lid', [3, 2, 4, 3, 2, 3, 2]],
            ['Syrup Salted Caramel Cafe 750ml', [1, 0, 1, 1, 0, 1, 1]],
            ['Artisan Chamomile & Earl Grey Tea Tin', [0, 1, 1, 0, 2, 1, 1]],
        ];

        foreach ($dailyUsage as [$itemName, $quantities]) {
            foreach ($quantities as $index => $quantity) {
                if ($quantity === 0) {
                    continue;
                }

                $takenAt = now()->subDays(6 - $index)->setTime(15, 30);

                if ($takenAt->isFuture()) {
                    $takenAt = now()->subMinutes(30);
                }

                $this->recordMovement($itemsByName[$itemName], $admin, StockMovement::TYPE_OUT, $quantity, $takenAt, 'Pemakaian Cafe Lounge');
            }
        }
    }

    /**
     * Record a past stock movement; current item stock is treated as the stock after the movement.
     */
    private function recordMovement(Item $item, User $admin, string $type, int $quantity, Carbon $occurredAt, ?string $note = null, ?RestockOrder $order = null): void
    {
        $stockAfter = $item->ready_stock;
        $stockBefore = $type === StockMovement::TYPE_IN ? max(0, $stockAfter - $quantity) : $stockAfter + $quantity;

        $movement = new StockMovement([
            'item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => $item->unit,
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'restock_order_id' => $order?->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'note' => $note,
        ]);

        $movement->created_at = $occurredAt;
        $movement->updated_at = $occurredAt;
        $movement->save();
    }
}
