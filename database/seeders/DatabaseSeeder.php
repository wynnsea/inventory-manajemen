<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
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

        $staff = User::updateOrCreate(
            ['email' => 'staf@inventory.com'],
            [
                'name' => 'Staf Gudang',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STAFF,
                'email_verified_at' => now(),
            ]
        );

        // 1. Seed Master Data Kategori Perhotelan (F&B, Coffee Shop & Minibar)
        $masterCategories = [
            [
                'code' => 'COF',
                'name' => 'Coffee & Espresso Bar',
                'description' => 'Biji kopi arabika, espresso house blend, dan specialty coffee untuk Cafe Lounge & Room Service.',
            ],
            [
                'code' => 'BEV',
                'name' => 'Dairy, Syrup & Beverage Mix',
                'description' => 'Susu fresh milk barista, oat milk, sirup gourmet, dan bubuk minuman racikan untuk customer.',
            ],
            [
                'code' => 'MNB',
                'name' => 'Tea, Tisane & Minibar Drink',
                'description' => 'Teh artisan, sparkling water, dan minuman botol siap jual untuk Lounge & Minibar kamar tamu.',
            ],
            [
                'code' => 'SNK',
                'name' => 'Pastry & Coffee Companion',
                'description' => 'Croissant butter, cookies premium, dan camilan pendamping kopi yang dijual ke tamu hotel.',
            ],
            [
                'code' => 'PKG',
                'name' => 'Takeaway Cup & Barista Supply',
                'description' => 'Paper cup double wall, iced cup PET, lid, dan kemasan takeaway untuk pesanan kopi tamu.',
            ],
        ];

        $categoriesByCode = [];
        foreach ($masterCategories as $categoryData) {
            $category = Category::updateOrCreate(
                ['code' => $categoryData['code']],
                $categoryData
            );
            $categoriesByCode[$category->code] = $category;
        }

        // 2. Seed Data Barang Perhotelan per Kategori
        $sampleItems = [
            // Kategori COF: Coffee & Espresso Bar
            [
                'category_id' => $categoriesByCode['COF']->id,
                'name' => 'House Blend Arabika Gayo & Toraja (1 Kg)',
                'unit' => 'pack',
                'ready_stock' => 16,
                'min_stock' => 5,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['COF']->id,
                'name' => 'Single Origin Bali Kintamani Roast Beans (500 gr)',
                'unit' => 'pack',
                'ready_stock' => 2,
                'min_stock' => 5,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['COF']->id,
                'name' => 'Decaf Colombian Espresso Beans (500 gr)',
                'unit' => 'pack',
                'ready_stock' => 0,
                'min_stock' => 3,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
                'active_order' => [
                    'qty_ordered' => 10,
                    'unit_price' => 165000,
                    'order_date' => now()->subDays(2)->toDateString(),
                    'expected_date' => now()->subDay()->toDateString(),
                    'ordered_by' => $admin->id,
                ],
            ],

            // Kategori BEV: Dairy, Syrup & Beverage Mix
            [
                'category_id' => $categoriesByCode['BEV']->id,
                'name' => 'Fresh Milk Barista Full Cream 1L (Isi 12)',
                'unit' => 'karton',
                'ready_stock' => 3,
                'min_stock' => 6,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['BEV']->id,
                'name' => 'Oat Milk Barista Edition 1L (Plant-Based)',
                'unit' => 'karton',
                'ready_stock' => 0,
                'min_stock' => 4,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['BEV']->id,
                'name' => 'Syrup Vanilla Madagascar Gourmet 750ml',
                'unit' => 'botol',
                'ready_stock' => 9,
                'min_stock' => 4,
                'needs_manual_order' => true,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['BEV']->id,
                'name' => 'Syrup Salted Caramel Cafe 750ml',
                'unit' => 'botol',
                'ready_stock' => 3,
                'min_stock' => 6,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
                'active_order' => [
                    'qty_ordered' => 18,
                    'unit_price' => 135000,
                    'order_date' => now()->subDay()->toDateString(),
                    'expected_date' => now()->addDays(2)->toDateString(),
                    'ordered_by' => $admin->id,
                ],
            ],
            [
                'category_id' => $categoriesByCode['BEV']->id,
                'name' => 'Pure Matcha Ceremonial Uji Powder (500 gr)',
                'unit' => 'pack',
                'ready_stock' => 8,
                'min_stock' => 3,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],

            // Kategori MNB: Tea, Tisane & Minibar Drink
            [
                'category_id' => $categoriesByCode['MNB']->id,
                'name' => 'Artisan Chamomile & Earl Grey Tea Tin',
                'unit' => 'kaleng',
                'ready_stock' => 14,
                'min_stock' => 5,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
            [
                'category_id' => $categoriesByCode['MNB']->id,
                'name' => 'Sparkling Natural Mineral Water 330ml (Minibar)',
                'unit' => 'krat',
                'ready_stock' => 0,
                'min_stock' => 5,
                'needs_manual_order' => true,
                'updated_by' => $admin->id,
            ],

            // Kategori SNK: Pastry & Coffee Companion
            [
                'category_id' => $categoriesByCode['SNK']->id,
                'name' => 'Belgian Speculoos Biscoff Coffee Pack (250 pcs)',
                'unit' => 'box',
                'ready_stock' => 11,
                'min_stock' => 4,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],

            // Kategori PKG: Takeaway Cup & Barista Supply
            [
                'category_id' => $categoriesByCode['PKG']->id,
                'name' => 'Hot Paper Cup Double Wall 12oz Hotel Logo + Lid',
                'unit' => 'slop',
                'ready_stock' => 22,
                'min_stock' => 8,
                'needs_manual_order' => false,
                'updated_by' => $admin->id,
            ],
        ];

        $suppliersByCategoryCode = [];
        foreach ([
            'COF' => ['PT Roastery Kopi Nusantara', 'Bu Rina Wulandari', '0812-3801-2245', 'Jl. Bypass Ngurah Rai No. 88, Denpasar'],
            'BEV' => ['CV Prima Dairy & Sirup', 'Pak Made Arsana', '0813-3712-5590', 'Jl. Gatot Subroto Barat No. 21, Denpasar'],
            'MNB' => ['PT Bali Minibar Supply', 'Bu Komang Sari', '0361-427-881', 'Jl. Sunset Road No. 45, Kuta'],
            'SNK' => ['CV Mitra Pastry Hotel', 'Pak Andi Pratama', '0821-4455-6120', 'Jl. Teuku Umar No. 102, Denpasar'],
            'PKG' => ['PT Kemasan Hijau Sejahtera', 'Bu Dewi Lestari', '0811-3988-704', 'Jl. Raya Sesetan No. 17, Denpasar'],
        ] as $categoryCode => [$supplierName, $contactPerson, $phone, $address]) {
            $suppliersByCategoryCode[$categoryCode] = Supplier::updateOrCreate(
                ['name' => $supplierName],
                ['contact_person' => $contactPerson, 'phone' => $phone, 'address' => $address],
            );
        }

        $storageLocationByCategoryCode = [
            'COF' => 'Gudang F&B · Rak A',
            'BEV' => 'Chiller Dapur Utama',
            'MNB' => 'Gudang Minibar · Rak C',
            'SNK' => 'Pantry Pastry · Rak D',
            'PKG' => 'Gudang Kemasan · Rak E',
        ];

        $purchasePriceByItemName = [
            'House Blend Arabika Gayo & Toraja (1 Kg)' => 285000,
            'Single Origin Bali Kintamani Roast Beans (500 gr)' => 165000,
            'Decaf Colombian Espresso Beans (500 gr)' => 165000,
            'Fresh Milk Barista Full Cream 1L (Isi 12)' => 228000,
            'Oat Milk Barista Edition 1L (Plant-Based)' => 480000,
            'Syrup Vanilla Madagascar Gourmet 750ml' => 145000,
            'Syrup Salted Caramel Cafe 750ml' => 135000,
            'Pure Matcha Ceremonial Uji Powder (500 gr)' => 390000,
            'Artisan Chamomile & Earl Grey Tea Tin' => 95000,
            'Sparkling Natural Mineral Water 330ml (Minibar)' => 210000,
            'Belgian Speculoos Biscoff Coffee Pack (250 pcs)' => 310000,
            'Hot Paper Cup Double Wall 12oz Hotel Logo + Lid' => 85000,
        ];

        $categoryCodeById = collect($categoriesByCode)->mapWithKeys(fn (Category $category, string $code): array => [$category->id => $code]);
        $skuCounters = [];
        $seededItems = [];

        foreach ($sampleItems as $data) {
            $activeOrder = $data['active_order'] ?? null;
            unset($data['active_order']);

            $categoryCode = $categoryCodeById[$data['category_id']];
            $skuCounters[$categoryCode] = ($skuCounters[$categoryCode] ?? 0) + 1;
            $data['sku'] = sprintf('%s-%03d', $categoryCode, $skuCounters[$categoryCode]);
            $data['supplier_id'] = $suppliersByCategoryCode[$categoryCode]->id;
            $data['storage_location'] = $storageLocationByCategoryCode[$categoryCode];
            $data['default_unit_price'] = $purchasePriceByItemName[$data['name']];

            $item = Item::updateOrCreate(
                ['name' => $data['name']],
                $data
            );

            $seededItems[$item->name] = $item;

            if ($activeOrder !== null) {
                RestockOrder::updateOrCreate(
                    [
                        'item_id' => $item->id,
                        'status' => RestockOrder::STATUS_ORDERED,
                    ],
                    [
                        'supplier_name' => $suppliersByCategoryCode[$categoryCode]->name,
                        'qty_ordered' => $activeOrder['qty_ordered'],
                        'unit_price' => $activeOrder['unit_price'],
                        'order_date' => $activeOrder['order_date'],
                        'expected_date' => $activeOrder['expected_date'],
                        'ordered_by' => $activeOrder['ordered_by'],
                    ]
                );
            }
        }

        if (ActivityLog::count() === 0) {
            $initialLogs = [
                [
                    'user_id' => $admin->id,
                    'item_id' => $seededItems['Decaf Colombian Espresso Beans (500 gr)']->id,
                    'item_name' => 'Decaf Colombian Espresso Beans (500 gr)',
                    'action' => ActivityLog::ACTION_CREATE_ORDER,
                    'description' => 'Membuat order restock "Decaf Colombian Espresso Beans (500 gr)" sebanyak +10 pack ke supplier roastery.',
                    'stock_before' => 0,
                    'stock_after' => 0,
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $admin->id,
                    'item_id' => $seededItems['Syrup Salted Caramel Cafe 750ml']->id,
                    'item_name' => 'Syrup Salted Caramel Cafe 750ml',
                    'action' => ActivityLog::ACTION_CREATE_ORDER,
                    'description' => 'Membuat order restock "Syrup Salted Caramel Cafe 750ml" sebanyak +18 botol untuk stok akhir pekan.',
                    'stock_before' => 3,
                    'stock_after' => 3,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ],
                [
                    'user_id' => $admin->id,
                    'item_id' => $seededItems['Syrup Vanilla Madagascar Gourmet 750ml']->id,
                    'item_name' => 'Syrup Vanilla Madagascar Gourmet 750ml',
                    'action' => ActivityLog::ACTION_FLAG_ORDER,
                    'description' => 'Menandai "Syrup Vanilla Madagascar Gourmet 750ml" sebagai Harus Diorder (persiapan Coffee Break Conference Hotel).',
                    'stock_before' => 9,
                    'stock_after' => 9,
                    'created_at' => now()->subHours(5),
                    'updated_at' => now()->subHours(5),
                ],
                [
                    'user_id' => $admin->id,
                    'item_id' => $seededItems['Oat Milk Barista Edition 1L (Plant-Based)']->id,
                    'item_name' => 'Oat Milk Barista Edition 1L (Plant-Based)',
                    'action' => ActivityLog::ACTION_UPDATE_STOCK,
                    'description' => 'Mengubah stok "Oat Milk Barista Edition 1L (Plant-Based)" (-2 karton) dari 2 menjadi 0 karton (dipakai di Coffee Bar Lobby).',
                    'stock_before' => 2,
                    'stock_after' => 0,
                    'created_at' => now()->subHours(2),
                    'updated_at' => now()->subHours(2),
                ],
                [
                    'user_id' => $admin->id,
                    'item_id' => $seededItems['House Blend Arabika Gayo & Toraja (1 Kg)']->id,
                    'item_name' => 'House Blend Arabika Gayo & Toraja (1 Kg)',
                    'action' => ActivityLog::ACTION_UPDATE_STOCK,
                    'description' => 'Mengubah stok "House Blend Arabika Gayo & Toraja (1 Kg)" (-1 pack) dari 17 menjadi 16 pack.',
                    'stock_before' => 17,
                    'stock_after' => 16,
                    'created_at' => now()->subMinutes(15),
                    'updated_at' => now()->subMinutes(15),
                ],
            ];

            foreach ($initialLogs as $log) {
                ActivityLog::create($log);
            }
        }

        $this->seedStockMovements($seededItems, $admin, $staff);
        $this->staggerItemUpdates($seededItems);

        StockMovement::where('item_id', $seededItems['Fresh Milk Barista Full Cream 1L (Isi 12)']->id)
            ->where('type', StockMovement::TYPE_IN)
            ->whereNull('expires_at')
            ->update(['expires_at' => now()->addDays(4)->toDateString()]);
    }

    /**
     * Seed a week of stock in/out history that ends exactly at each item's current stock.
     *
     * @param  array<string, Item>  $seededItems
     */
    private function seedStockMovements(array $seededItems, User $admin, User $staff): void
    {
        if (StockMovement::count() > 0) {
            return;
        }

        $receivedMilkOrder = RestockOrder::create([
            'item_id' => $seededItems['Fresh Milk Barista Full Cream 1L (Isi 12)']->id,
            'supplier_name' => $seededItems['Fresh Milk Barista Full Cream 1L (Isi 12)']->supplier?->name,
            'qty_ordered' => 6,
            'qty_received' => 6,
            'unit_price' => 228000,
            'order_date' => now()->subDays(6)->toDateString(),
            'status' => RestockOrder::STATUS_RECEIVED,
            'ordered_by' => $admin->id,
            'received_by' => $staff->id,
            'received_at' => now()->subDays(5),
        ]);

        RestockOrder::create([

            'item_id' => $seededItems['Sparkling Natural Mineral Water 330ml (Minibar)']->id,

            'supplier_name' => $seededItems['Sparkling Natural Mineral Water 330ml (Minibar)']->supplier?->name,

            'qty_ordered' => 10,

            'unit_price' => 210000,

            'order_date' => now()->subDays(4)->toDateString(),

            'status' => RestockOrder::STATUS_CANCELLED,

            'ordered_by' => $admin->id,

            'cancelled_at' => now()->subDays(3)->setTime(9, 0),

            'cancelled_by' => $admin->id,

            'cancel_reason' => 'Supplier kehabisan stok, order ulang minggu depan',

        ]);

        $receivedOrders = [];
        foreach ([
            'Artisan Chamomile & Earl Grey Tea Tin' => [12, 95000, 12, 10, $staff],
            'Belgian Speculoos Biscoff Coffee Pack (250 pcs)' => [10, 310000, 10, 9, $admin],
            'Syrup Vanilla Madagascar Gourmet 750ml' => [6, 145000, 9, 8, $staff],
        ] as $itemName => [$quantity, $unitPrice, $orderedDaysAgo, $receivedDaysAgo, $receiver]) {
            $receivedOrders[$itemName] = RestockOrder::create([
                'item_id' => $seededItems[$itemName]->id,
                'supplier_name' => $seededItems[$itemName]->supplier?->name,
                'qty_ordered' => $quantity,
                'qty_received' => $quantity,
                'unit_price' => $unitPrice,
                'order_date' => now()->subDays($orderedDaysAgo)->toDateString(),
                'status' => RestockOrder::STATUS_RECEIVED,
                'ordered_by' => $admin->id,
                'received_by' => $receiver->id,
                'received_at' => now()->subDays($receivedDaysAgo)->setTime(10, 30),
            ]);
        }

        /** @var array<string, list<array{0: int, 1: User, 2: string|null, 3: CarbonInterface, 4?: RestockOrder}>> $histories */
        $histories = [
            'House Blend Arabika Gayo & Toraja (1 Kg)' => [
                [10, $admin, 'Pembelian langsung ke roastery', now()->subDays(6)->setTime(9, 15)],
                [-2, $staff, 'Coffee Bar Lobby', now()->subDays(3)->setTime(7, 40)],
                [-1, $staff, 'Coffee Bar Lobby', now()->subMinutes(15)],
            ],
            'Fresh Milk Barista Full Cream 1L (Isi 12)' => [
                [6, $staff, null, now()->subDays(5)->setTime(10, 5), $receivedMilkOrder],
                [-4, $staff, 'Room service sarapan', now()->subDays(3)->setTime(6, 30)],
                [-2, $staff, 'Coffee Bar Lobby', now()->subDay()->setTime(8, 10)],
            ],
            'Oat Milk Barista Edition 1L (Plant-Based)' => [
                [-3, $staff, 'Breakfast buffet', now()->subDays(2)->setTime(6, 45)],
                [-2, $staff, 'Coffee Bar Lobby', now()->subHours(2)],
            ],
            'Artisan Chamomile & Earl Grey Tea Tin' => [
                [12, $staff, null, now()->subDays(10)->setTime(10, 30), $receivedOrders['Artisan Chamomile & Earl Grey Tea Tin']],
                [-2, $staff, 'Minibar kamar lantai 12', now()->subDays(4)->setTime(14, 20)],
                [-1, $staff, 'Lounge eksekutif', now()->subDay()->setTime(16, 0)],
            ],
            'Hot Paper Cup Double Wall 12oz Hotel Logo + Lid' => [
                [20, $admin, 'Pembelian langsung', now()->subDays(5)->setTime(11, 0)],
                [-8, $staff, 'Takeaway pagi', now()->subDays(2)->setTime(7, 5)],
            ],
            'Single Origin Bali Kintamani Roast Beans (500 gr)' => [
                [-3, $staff, 'Manual brew bar', now()->subDays(3)->setTime(15, 30)],
            ],
            'Sparkling Natural Mineral Water 330ml (Minibar)' => [
                [-5, $staff, 'Isi ulang minibar', now()->subDay()->setTime(13, 15)],
            ],
            'Belgian Speculoos Biscoff Coffee Pack (250 pcs)' => [
                [10, $admin, null, now()->subDays(9)->setTime(10, 30), $receivedOrders['Belgian Speculoos Biscoff Coffee Pack (250 pcs)']],
                [-3, $staff, 'Coffee break ruang meeting', now()->subDays(6)->setTime(14, 0)],
            ],
            'Syrup Vanilla Madagascar Gourmet 750ml' => [
                [6, $staff, null, now()->subDays(8)->setTime(10, 30), $receivedOrders['Syrup Vanilla Madagascar Gourmet 750ml']],
                [-3, $staff, 'Coffee Bar Lobby', now()->subDays(4)->setTime(9, 20)],
            ],
            'Pure Matcha Ceremonial Uji Powder (500 gr)' => [
                [4, $admin, 'Retur dari outlet pool bar', now()->subDays(2)->setTime(17, 45)],
            ],
        ];

        foreach ($histories as $itemName => $movements) {
            $item = $seededItems[$itemName];
            $stock = $item->ready_stock - array_sum(array_column($movements, 0));

            foreach ($movements as $movement) {
                [$change, $user, $note, $movedAt] = $movement;
                $stockAfter = $stock + $change;

                (new StockMovement)->forceFill([
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'unit' => $item->unit,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'restock_order_id' => ($movement[4] ?? null)?->id,
                    'source' => isset($movement[4]) ? StockMovement::SOURCE_ORDER : StockMovement::SOURCE_MANUAL,
                    'type' => $change > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT,
                    'quantity' => abs($change),
                    'stock_before' => $stock,
                    'stock_after' => $stockAfter,
                    'note' => $note,
                    'created_at' => $movedAt,
                    'updated_at' => $movedAt,
                ])->save();

                $stock = $stockAfter;
            }
        }
    }

    /**
     * Give each item a realistic "last updated" time instead of the moment of seeding.
     *
     * @param  array<string, Item>  $seededItems
     */
    private function staggerItemUpdates(array $seededItems): void
    {
        foreach (array_values($seededItems) as $position => $item) {
            $lastMovementAt = StockMovement::where('item_id', $item->id)->max('created_at');

            Item::whereKey($item->id)->update([
                'updated_at' => $lastMovementAt ?? now()->subHours(5 + ($position * 7)),
            ]);
        }
    }
}
