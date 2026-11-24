<?php

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

describe('Authentication & Root Login View', function () {
    test('renders login view directly on root url for guests', function () {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Masuk ke Dashboard');
    });

    test('offers quick fill buttons for each demo account when demo login is enabled', function () {
        config(['app.demo_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk sebagai')
            ->assertSee('admin@inventory.com')
            ->assertSee('manajemen@inventory.com')
            ->assertSee('staf@inventory.com');
    });

    test('hides the quick fill buttons when demo login is disabled', function () {
        config(['app.demo_login' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Masuk sebagai')
            ->assertDontSee('manajemen@inventory.com');
    });

    test('redirects authenticated user from root url to dashboard', function () {
        $user = User::factory()->management()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect(route('dashboard'));
    });

    test('authenticates user with valid credentials and redirects to dashboard', function () {
        $user = User::factory()->admin()->create([
            'email' => 'admin@inventory.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@inventory.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    });

    test('rejects login with invalid password', function () {
        User::factory()->create([
            'email' => 'admin@inventory.com',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@inventory.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    });

    test('logs out authenticated user and redirects to root login', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    });
});

describe('Dashboard KPI & Role Rendering', function () {
    test('calculates kpi stats accurately and renders dashboard without lazy loading', function () {
        $admin = User::factory()->admin()->create();

        // 1. Ready Stock (> min_stock)
        Item::factory()->create(['name' => 'Item Ready', 'ready_stock' => 20, 'min_stock' => 5]);
        // 2. Low Stock (needs order)
        Item::factory()->create(['name' => 'Item Low', 'ready_stock' => 3, 'min_stock' => 5]);
        // 3. Out of Stock (0, needs order)
        Item::factory()->outOfStock()->create(['name' => 'Item Empty', 'min_stock' => 5]);
        // 4. Out of Stock but already on active order
        $orderedItem = Item::factory()->outOfStock()->create(['name' => 'Item On Order', 'min_stock' => 5]);
        RestockOrder::factory()->create([
            'item_id' => $orderedItem->id,
            'qty_ordered' => 25,
            'unit_price' => 10000,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('stats', [
                'items_count' => 4,
                'ready_count' => 2,
                'out_of_stock_count' => 2,
                'needs_order_count' => 2,
                'active_orders_count' => 1,
                'active_orders_qty' => 25,
                'active_orders_value' => 250000,
                'late_orders_count' => 0,
            ])
            ->assertSee('Tambah Barang Baru')
            ->assertSee('Data terakhir diperbarui:');
    });

    test('renders each dedicated feature page cleanly and hides admin actions for management role', function () {
        $admin = User::factory()->admin()->create();
        $management = User::factory()->management()->create();
        $category = Category::factory()->create(['code' => 'COF', 'name' => 'Coffee & Espresso Bar']);
        $item = Item::factory()->create([
            'category_id' => $category->id,
            'name' => 'Kertas HVS',
            'ready_stock' => 0,
            'min_stock' => 5,
        ]);
        RestockOrder::factory()->create([
            'item_id' => $item->id,
            'qty_ordered' => 10,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        // Management read-only checks across dedicated feature pages
        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Pantau (Read-Only)')
            ->assertDontSee('Tambah Barang Baru');

        $this->actingAs($management)->get(route('items.index'))
            ->assertOk()
            ->assertViewIs('items.index')
            ->assertDontSee('Edit Detail Barang')
            ->assertDontSee('Tambah Barang Baru');

        $this->actingAs($management)->get(route('orders.needs-order'))
            ->assertOk()
            ->assertViewIs('orders.needs-order')
            ->assertDontSee('Buat Order');

        $this->actingAs($management)->get(route('orders.active'))
            ->assertOk()
            ->assertViewIs('orders.active')
            ->assertDontSee('Konfirmasi Barang Datang');

        $this->actingAs($management)->get(route('orders.out-of-stock'))
            ->assertOk()
            ->assertViewIs('orders.out-of-stock');

        $this->actingAs($management)->get(route('categories.index'))
            ->assertOk()
            ->assertViewIs('categories.index')
            ->assertDontSee('Tambah Kategori Baru');

        $this->actingAs($management)->get(route('activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($management)->get(route('users.index'))
            ->assertForbidden();

        // Admin checks on dedicated pages
        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('Edit Detail Barang');

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertSee('Tambah Akun User');
    });
});

describe('Admin Inventory & Restock Operations', function () {
    test('allows admin to create, update, and archive an item', function () {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->post(route('items.store'), [
            'name' => 'Scanner Barcode Wireless',
            'unit' => 'unit',
            'ready_stock' => 12,
            'min_stock' => 3,
            'needs_manual_order' => true,
        ]);

        $createResponse->assertRedirect();
        $item = Item::where('name', 'Scanner Barcode Wireless')->firstOrFail();
        expect($item->ready_stock)->toBe(12);
        expect($item->needs_manual_order)->toBeTrue();

        $updateResponse = $this->actingAs($admin)->put(route('items.update', $item), [
            'name' => 'Scanner Barcode 2D Pro',
            'unit' => 'pcs',
            'ready_stock' => 8,
            'min_stock' => 4,
        ]);

        $updateResponse->assertRedirect();
        $item->refresh();
        expect($item->name)->toBe('Scanner Barcode 2D Pro');
        expect($item->ready_stock)->toBe(12);
        expect($item->needs_manual_order)->toBeFalse();

        $archiveResponse = $this->actingAs($admin)->patch(route('items.archive', $item));
        $archiveResponse->assertRedirect();
        expect($item->fresh()->archived_at)->not->toBeNull();
    });

    test('allows admin to toggle manual order flag', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['needs_manual_order' => false]);

        $this->actingAs($admin)
            ->patch(route('items.toggle-manual-order', $item))
            ->assertRedirect();

        expect($item->fresh()->needs_manual_order)->toBeTrue();
    });

    test('allows admin to create a restock order and receive it into ready stock', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create([
            'ready_stock' => 2,
            'min_stock' => 5,
            'needs_manual_order' => true,
        ]);

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 20,
            'unit_price' => 50000,
            'order_date' => '2026-11-05',
        ])->assertRedirect();

        $order = RestockOrder::whereBelongsTo($item)->firstOrFail();
        expect($order->status)->toBe(RestockOrder::STATUS_ORDERED);
        expect($order->qty_ordered)->toBe(20);

        $this->actingAs($admin)
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect();

        $order->refresh();
        $item->refresh();

        expect($order->status)->toBe(RestockOrder::STATUS_RECEIVED);
        expect($item->ready_stock)->toBe(22);
        expect($item->needs_manual_order)->toBeFalse();
    });

    test('does not add stock again when an order was received by a concurrent request', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);
        $order = RestockOrder::factory()->create([
            'item_id' => $item->id,
            'qty_ordered' => 20,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $concurrentReceiveApplied = false;
        RestockOrder::retrieved(function (RestockOrder $retrievedOrder) use (&$concurrentReceiveApplied): void {
            if ($concurrentReceiveApplied) {
                return;
            }

            $concurrentReceiveApplied = true;
            RestockOrder::whereKey($retrievedOrder->id)->update(['status' => RestockOrder::STATUS_RECEIVED]);
            Item::whereKey($retrievedOrder->item_id)->increment('ready_stock', $retrievedOrder->qty_ordered);
        });

        $this->actingAs($admin)
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect()
            ->assertSessionHas('status', 'Order ini sudah dikonfirmasi datang sebelumnya.');

        expect($concurrentReceiveApplied)->toBeTrue();
        expect($item->fresh()->ready_stock)->toBe(22);
        expect(ActivityLog::where('action', ActivityLog::ACTION_RECEIVE_ORDER)->count())->toBe(0);
    });

    test('defaults the order date to today in jakarta time', function () {
        $admin = User::factory()->admin()->create();

        $this->travelTo(Carbon::parse('2026-11-05 18:00:00', 'UTC'));

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2026-11-06');
    });
});

describe('Activity Log Visibility', function () {
    test('gives admin a log link and access to the activity log page', function () {
        $admin = User::factory()->admin()->create();
        ActivityLog::create([
            'user_id' => $admin->id,
            'item_name' => 'Barang Tercatat',
            'action' => ActivityLog::ACTION_UPDATE_STOCK,
            'description' => 'Mengubah stok.',
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('activity-logs.index'));

        $this->actingAs($admin)->get(route('activity-logs.index'))
            ->assertOk()
            ->assertViewIs('activity-logs.index')
            ->assertSee('Barang Tercatat');
    });

    test('hides activity entries and log links from management on the dashboard', function () {
        $admin = User::factory()->admin()->create();
        $management = User::factory()->management()->create();
        ActivityLog::create([
            'user_id' => $admin->id,
            'item_name' => 'Barang Tercatat',
            'action' => ActivityLog::ACTION_UPDATE_STOCK,
            'description' => 'Mengubah stok.',
        ]);

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Barang Tercatat')
            ->assertDontSee(route('activity-logs.index'));
    });
});

describe('Management Monitoring View', function () {
    test('shows out of stock items and active orders with their date and quantity', function () {
        $management = User::factory()->management()->create();
        Item::factory()->outOfStock()->create(['name' => 'Barang Kosong']);
        Item::factory()->lowStock()->create(['name' => 'Barang Menipis']);
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['name' => 'Barang Dipesan', 'unit' => 'box'])->id,
            'qty_ordered' => 14,
            'order_date' => '2026-11-03',
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Barang Kosong')
            ->assertDontSee('Barang Menipis')
            ->assertSee('Barang Dipesan')
            ->assertSee('+14 box')
            ->assertSee('03 Nov 2026');
    });

    test('hides restock planning and category links from management', function () {
        $management = User::factory()->management()->create();

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Harus Diorder')
            ->assertDontSee(route('orders.needs-order'))
            ->assertDontSee(route('categories.index'))
            ->assertSee(route('items.index'))
            ->assertSee(route('orders.out-of-stock'))
            ->assertSee(route('orders.active'));
    });

    test('shows low stock items as ready for management but needing an order for admin', function () {
        $admin = User::factory()->admin()->create();
        $management = User::factory()->management()->create();
        Item::factory()->lowStock()->create();

        $this->actingAs($management)->get(route('items.index'))
            ->assertOk()
            ->assertSee('Ready Stock')
            ->assertDontSee('Harus Diorder');

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('Harus Diorder');
    });
});

describe('Take Stock', function () {
    test('reduces stock by the taken quantity and records it in the activity log', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10, 'unit' => 'pack']);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => 3])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        expect($item->ready_stock)->toBe(7);
        expect($item->updated_by)->toBe($admin->id);

        $log = ActivityLog::where('action', ActivityLog::ACTION_TAKE_STOCK)->firstOrFail();
        expect($log->user_id)->toBe($admin->id);
        expect($log->item_id)->toBe($item->id);
        expect($log->stock_before)->toBe(10);
        expect($log->stock_after)->toBe(7);
        expect($log->actionLabel())->toBe('Ambil Stok');

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_OUT);
        expect($movement->quantity)->toBe(3);
        expect($movement->user_id)->toBe($admin->id);
    });

    test('records the optional note and shows it escaped in the activity log', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), [
                'quantity' => 2,
                'note' => '<b>Coffee Bar Lobby</b>',
            ])
            ->assertSessionHasNoErrors();

        $log = ActivityLog::where('action', ActivityLog::ACTION_TAKE_STOCK)->firstOrFail();
        expect($log->description)->toContain('Keterangan: <b>Coffee Bar Lobby</b>');

        $this->actingAs($admin)->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('<b>Coffee Bar Lobby</b>')
            ->assertDontSee('<b>Coffee Bar Lobby</b>', false);
    });

    test('takes stock without a note', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => 2, 'note' => ''])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(8);
        expect(ActivityLog::where('action', ActivityLog::ACTION_TAKE_STOCK)->firstOrFail()->description)->not->toContain('Keterangan');
    });

    test('rejects a note longer than the limit', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), [
                'quantity' => 2,
                'note' => str_repeat('a', 101),
            ])
            ->assertSessionHasErrors('note');

        expect($item->fresh()->ready_stock)->toBe(10);
    });

    test('keeps the log description within the column length for long names and notes', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10, 'name' => str_repeat('b', 240)]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), [
                'quantity' => 2,
                'note' => str_repeat('c', 100),
            ])
            ->assertSessionHasNoErrors();

        expect(mb_strlen(ActivityLog::where('action', ActivityLog::ACTION_TAKE_STOCK)->firstOrFail()->description))->toBeLessThanOrEqual(255);
    });

    test('moves an item to out of stock when all of its stock is taken', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 4]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => 4])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(0);
        expect(Item::outOfStock()->whereKey($item->id)->exists())->toBeTrue();
    });

    test('rejects taking more than the remaining stock', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);

        $this->actingAs($admin)
            ->from(route('items.index'))
            ->post(route('items.stock-out.store', $item), ['quantity' => 3])
            ->assertRedirect(route('items.index'))
            ->assertSessionHasErrors('quantity');

        expect($item->fresh()->ready_stock)->toBe(2);
        expect(ActivityLog::where('action', ActivityLog::ACTION_TAKE_STOCK)->exists())->toBeFalse();
    });

    test('checks the remaining stock at the moment the stock is taken', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $concurrentTakeApplied = false;
        Item::retrieved(function (Item $retrievedItem) use (&$concurrentTakeApplied): void {
            if ($concurrentTakeApplied) {
                return;
            }

            $concurrentTakeApplied = true;
            Item::whereKey($retrievedItem->id)->update(['ready_stock' => 1]);
        });

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => 3])
            ->assertSessionHasErrors('quantity');

        expect($concurrentTakeApplied)->toBeTrue();
        expect($item->fresh()->ready_stock)->toBe(1);
    });

    test('rejects an invalid quantity', function (mixed $invalidQuantity) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => $invalidQuantity])
            ->assertSessionHasErrors('quantity');

        expect($item->fresh()->ready_stock)->toBe(5);
    })->with([
        'missing' => [null],
        'zero' => [0],
        'negative' => [-1],
        'not a number' => ['banyak'],
    ]);

    test('blocks management from taking stock', function () {
        $management = User::factory()->management()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($management)
            ->post(route('items.stock-out.store', $item), ['quantity' => 1])
            ->assertForbidden();

        expect($item->fresh()->ready_stock)->toBe(5);
    });

    test('returns to the stock out page after taking stock', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($admin)
            ->from(route('items.stock-out'))
            ->post(route('items.stock-out.store', $item), ['quantity' => 1])
            ->assertRedirect(route('items.stock-out'));
    });
});

describe('Stock Out Page', function () {
    test('lists ready and low stock items but not out of stock items', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create(['name' => 'Barang Aman', 'ready_stock' => 20, 'min_stock' => 5]);
        Item::factory()->create(['name' => 'Barang Pas Minimum', 'ready_stock' => 5, 'min_stock' => 5]);
        Item::factory()->outOfStock()->create(['name' => 'Barang Kosong']);

        $this->actingAs($admin)->get(route('items.stock-out'))
            ->assertOk()
            ->assertViewIs('items.stock-out')
            ->assertSee('Barang Aman')
            ->assertSee('Barang Pas Minimum')
            ->assertSee('Hampir Habis')
            ->assertSee('Ready Stock')
            ->assertSee('Ambil Stok')
            ->assertDontSee('Barang Kosong');
    });

    test('blocks management from the stock out page and hides its link', function () {
        $management = User::factory()->management()->create();

        $this->actingAs($management)->get(route('items.stock-out'))
            ->assertForbidden();

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('items.stock-out'));
    });

    test('offers taking stock only from the stock out page', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee(route('items.stock-out'))
            ->assertDontSee('takeStockModalOpen')
            ->assertDontSee('name="quantity"', false);
    });
});

describe('Sidebar Order Counts', function () {
    test('shows counts only on the order menus for admin', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->lowStock()->count(3)->create();
        RestockOrder::factory()->count(2)->create([
            'item_id' => Item::factory()->create(['ready_stock' => 20])->id,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $response = $this->actingAs($admin)->get(route('items.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Harus Diorder', '3', 'Sedang Diorder', '2', 'Stok Habis']);

        expect(substr_count($response->getContent(), 'data-sidebar-count'))->toBe(2);
    });

    test('shows only the active order count to management', function () {
        $management = User::factory()->management()->create();
        Item::factory()->lowStock()->count(3)->create();
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['ready_stock' => 20])->id,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $response = $this->actingAs($management)->get(route('items.index'));

        $response->assertOk();

        expect(substr_count($response->getContent(), 'data-sidebar-count'))->toBe(1);
    });

    test('hides a count when it is zero', function () {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        expect(substr_count($response->getContent(), 'data-sidebar-count'))->toBe(0);
    });
});

describe('Staff Role', function () {
    test('lets staff take stock and records the movement under their name', function () {
        $staff = User::factory()->staff()->create(['name' => 'Staf Gudang']);
        $item = Item::factory()->create(['ready_stock' => 10, 'unit' => 'pack']);

        $this->actingAs($staff)
            ->from(route('items.stock-out'))
            ->post(route('items.stock-out.store', $item), ['quantity' => 3, 'note' => 'dipakai bar'])
            ->assertRedirect(route('items.stock-out'))
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(7);

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_OUT);
        expect($movement->user_id)->toBe($staff->id);
        expect($movement->user_name)->toBe('Staf Gudang');
        expect($movement->item_id)->toBe($item->id);
        expect($movement->quantity)->toBe(3);
        expect($movement->stock_before)->toBe(10);
        expect($movement->stock_after)->toBe(7);
        expect($movement->note)->toBe('dipakai bar');
    });

    test('lets staff confirm an order arrival and records it as stock in', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);
        $order = RestockOrder::factory()->create([
            'item_id' => $item->id,
            'qty_ordered' => 15,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($staff)
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect();

        expect($item->fresh()->ready_stock)->toBe(17);
        expect($order->fresh()->received_by)->toBe($staff->id);

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_IN);
        expect($movement->restock_order_id)->toBe($order->id);
        expect($movement->user_id)->toBe($staff->id);
        expect($movement->quantity)->toBe(15);
    });

    test('sends staff to the stock out page instead of the dashboard', function () {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertRedirect(route('items.stock-out'));
    });

    test('blocks staff from pages and actions outside their role', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);
        $category = Category::factory()->create();

        foreach ([
            route('items.index'),
            route('categories.index'),
            route('orders.needs-order'),
            route('orders.out-of-stock'),
            route('items.stock-in'),
            route('activity-logs.index'),
            route('users.index'),
        ] as $forbiddenPage) {
            $this->actingAs($staff)->get($forbiddenPage)->assertForbidden();
        }

        $this->actingAs($staff)->post(route('items.store'), ['name' => 'X', 'unit' => 'pcs', 'ready_stock' => 1, 'min_stock' => 1])->assertForbidden();
        $this->actingAs($staff)->put(route('items.update', $item), ['name' => 'X', 'unit' => 'pcs', 'ready_stock' => 99, 'min_stock' => 1])->assertForbidden();
        $this->actingAs($staff)->patch(route('items.archive', $item))->assertForbidden();
        $this->actingAs($staff)->post(route('items.stock-in.store', $item), ['quantity' => 5])->assertForbidden();
        $this->actingAs($staff)->post(route('items.restock-orders.store', $item), ['qty_ordered' => 5, 'order_date' => '2026-11-06'])->assertForbidden();
        $this->actingAs($staff)->patch(route('items.toggle-manual-order', $item))->assertForbidden();
        $this->actingAs($staff)->delete(route('categories.destroy', $category))->assertForbidden();

        expect($item->fresh()->ready_stock)->toBe(5);
        expect(StockMovement::count())->toBe(0);
    });

    test('shows staff only the stock out, active orders and history menus', function () {
        $staff = User::factory()->staff()->create();
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['ready_stock' => 3])->id,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($staff)->get(route('orders.active'))
            ->assertOk()
            ->assertSee('Konfirmasi Barang Datang')
            ->assertSee(route('items.stock-out'))
            ->assertSee(route('stock-movements.index'))
            ->assertDontSee('href="'.route('items.index').'"', false)
            ->assertDontSee(route('items.stock-in'))
            ->assertDontSee(route('orders.out-of-stock'))
            ->assertSee('Staf');
    });

    test('lets admin create a staff account', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Staf Baru',
            'email' => 'staf.baru@inventory.com',
            'role' => User::ROLE_STAFF,
            'password' => 'password123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect(User::where('email', 'staf.baru@inventory.com')->firstOrFail()->isStaff())->toBeTrue();
    });

    test('keeps management from taking stock or confirming arrivals', function () {
        $management = User::factory()->management()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($management)->post(route('items.stock-out.store', $item), ['quantity' => 1])->assertForbidden();
        $this->actingAs($management)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])->assertForbidden();
        $this->actingAs($management)->get(route('orders.active'))->assertOk()->assertDontSee('Konfirmasi Barang Datang');

        expect($item->fresh()->ready_stock)->toBe(5);
    });
});

describe('Stock In', function () {
    test('lets admin add stock with a note and records it', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->outOfStock()->create(['unit' => 'botol']);

        $this->actingAs($admin)
            ->from(route('items.stock-in'))
            ->post(route('items.stock-in.store', $item), ['quantity' => 6, 'note' => 'retur dari outlet'])
            ->assertRedirect(route('items.stock-in'))
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(6);
        expect(Item::readyStock()->whereKey($item->id)->exists())->toBeTrue();

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_IN);
        expect($movement->restock_order_id)->toBeNull();
        expect($movement->stock_before)->toBe(0);
        expect($movement->stock_after)->toBe(6);
        expect($movement->note)->toBe('retur dari outlet');

        expect(ActivityLog::where('action', ActivityLog::ACTION_STOCK_IN)->sole()->actionLabel())->toBe('Stok Masuk');
    });

    test('rejects an invalid stock in quantity', function (mixed $invalidQuantity) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($admin)
            ->post(route('items.stock-in.store', $item), ['quantity' => $invalidQuantity])
            ->assertSessionHasErrors('quantity');

        expect($item->fresh()->ready_stock)->toBe(5);
        expect(StockMovement::count())->toBe(0);
    })->with([
        'missing' => [null],
        'zero' => [0],
        'not a number' => ['banyak'],
    ]);

    test('lists every item on the stock in page, including out of stock ones', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->outOfStock()->create(['name' => 'Barang Kosong']);
        Item::factory()->create(['name' => 'Barang Ada', 'ready_stock' => 9]);

        $this->actingAs($admin)->get(route('items.stock-in'))
            ->assertOk()
            ->assertViewIs('items.stock-in')
            ->assertSee('Barang Kosong')
            ->assertSee('Barang Ada')
            ->assertSee('Tambah Stok');
    });

    test('blocks management from stock in', function () {
        $management = User::factory()->management()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs($management)->get(route('items.stock-in'))->assertForbidden();
        $this->actingAs($management)->post(route('items.stock-in.store', $item), ['quantity' => 5])->assertForbidden();

        expect($item->fresh()->ready_stock)->toBe(5);
    });
});

describe('Stock Movement History', function () {
    test('shows admin every movement with who, how much and the note', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create(['name' => 'Staf Satu']);
        StockMovement::factory()->out()->create(['user_id' => $staff->id, 'user_name' => 'Staf Satu', 'item_name' => 'Barang Keluar A', 'quantity' => 4, 'note' => 'untuk lobby']);
        StockMovement::factory()->in()->create(['user_id' => $admin->id, 'user_name' => $admin->name, 'item_name' => 'Barang Masuk B', 'quantity' => 9]);

        $this->actingAs($admin)->get(route('stock-movements.index'))
            ->assertOk()
            ->assertViewIs('stock-movements.index')
            ->assertSee('Barang Keluar A')
            ->assertSee('Barang Masuk B')
            ->assertSee('Staf Satu')
            ->assertSee('untuk lobby')
            ->assertSee('-4')
            ->assertSee('+9');
    });

    test('filters the history by type and by person', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        StockMovement::factory()->out()->create(['user_id' => $staff->id, 'item_name' => 'Keluar Staf']);
        StockMovement::factory()->in()->create(['user_id' => $admin->id, 'item_name' => 'Masuk Admin']);

        $this->actingAs($admin)->get(route('stock-movements.index', ['type' => StockMovement::TYPE_OUT]))
            ->assertOk()
            ->assertSee('Keluar Staf')
            ->assertDontSee('Masuk Admin');

        $this->actingAs($admin)->get(route('stock-movements.index', ['user' => $admin->id]))
            ->assertOk()
            ->assertSee('Masuk Admin')
            ->assertDontSee('Keluar Staf');
    });

    test('lets management read the full history', function () {
        $management = User::factory()->management()->create();
        StockMovement::factory()->out()->create(['item_name' => 'Barang Dipantau']);

        $this->actingAs($management)->get(route('stock-movements.index'))
            ->assertOk()
            ->assertSee('Barang Dipantau');

        $this->actingAs($management)->get(route('dashboard'))
            ->assertSee(route('stock-movements.index'));
    });

    test('shows staff only their own movements, even when filtering by someone else', function () {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        StockMovement::factory()->out()->create(['user_id' => $staff->id, 'item_name' => 'Ambilan Sendiri']);
        StockMovement::factory()->out()->create(['user_id' => $otherStaff->id, 'item_name' => 'Ambilan Orang Lain']);

        $this->actingAs($staff)->get(route('stock-movements.index', ['user' => $otherStaff->id]))
            ->assertOk()
            ->assertSee('Ambilan Sendiri')
            ->assertDontSee('Ambilan Orang Lain');
    });

    test('keeps history after the item is archived and the user is deleted', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create(['name' => 'Staf Lama']);
        $item = Item::factory()->create(['name' => 'Barang Lama', 'ready_stock' => 5]);

        $this->actingAs($staff)->post(route('items.stock-out.store', $item), ['quantity' => 2]);
        $this->actingAs($admin)->patch(route('items.archive', $item));
        $this->actingAs($admin)->delete(route('users.destroy', $staff));

        $movement = StockMovement::sole();
        expect($movement->item_id)->toBe($item->id);
        expect($movement->user_id)->toBeNull();

        $this->actingAs($admin)->get(route('stock-movements.index'))
            ->assertOk()
            ->assertSee('Barang Lama')
            ->assertSee('Staf Lama');
    });

    test('records an order arrival confirmed by admin as stock in', function () {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['ready_stock' => 1])->id,
            'qty_ordered' => 8,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')]);

        expect(StockMovement::where('type', StockMovement::TYPE_IN)->where('restock_order_id', $order->id)->sole()->quantity)->toBe(8);
    });
});

describe('Live Updates', function () {
    test('reports the latest change and moves forward after a stock change', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->travelTo(now()->subMinutes(10));
        $item->touch();
        $this->travelBack();

        $before = $this->actingAs($staff)->getJson(route('live.last-updated'))
            ->assertOk()
            ->json('last_updated_at');

        $this->actingAs($staff)->post(route('items.stock-out.store', $item), ['quantity' => 1]);

        $after = $this->actingAs($staff)->getJson(route('live.last-updated'))->json('last_updated_at');

        expect($before)->not->toBeNull();
        expect($after)->not->toBe($before);
    });

    test('requires login for the live update endpoint', function () {
        $this->getJson(route('live.last-updated'))->assertUnauthorized();
    });

    test('turns on live refresh only for management', function () {
        $management = User::factory()->management()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-live-refresh', false)
            ->assertSee('liveRefresh: true', false);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-live-refresh', false);
    });
});

describe('Order Safeguards', function () {
    test('rejects a second order while the item still has an active one', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create();
        RestockOrder::factory()->create(['item_id' => $item->id, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)
            ->post(route('items.restock-orders.store', $item), ['qty_ordered' => 10, 'unit_price' => 50000, 'order_date' => '2026-11-06'])
            ->assertSessionHasErrors('qty_ordered');

        expect(RestockOrder::whereBelongsTo($item)->count())->toBe(1);
    });

    test('lets admin remove an order entered by mistake so the item needs ordering again', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create(['name' => 'Barang Batal']);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 12, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)
            ->delete(route('restock-orders.destroy', $order))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($order);
        expect(Item::needsRestock()->whereKey($item->id)->exists())->toBeTrue();

        $log = ActivityLog::where('action', ActivityLog::ACTION_REMOVE_ORDER)->sole();
        expect($log->actionLabel())->toBe('Hapus Order (Salah Input)');
        expect($log->item_name)->toBe('Barang Batal');
    });

    test('refuses to cancel an order that already arrived', function () {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($admin)
            ->delete(route('restock-orders.destroy', $order))
            ->assertSessionHasErrors('order');

        $this->assertModelExists($order);
    });

    test('allows only admin to cancel orders', function () {
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_ORDERED]);

        foreach ([User::factory()->staff()->create(), User::factory()->management()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->delete(route('restock-orders.destroy', $order))->assertForbidden();
        }

        $this->assertModelExists($order);
    });

    test('shows the cancel button to admin only on active orders', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        RestockOrder::factory()->create(['status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('orders.active'))->assertSee('Batalkan');
        $this->actingAs($staff)->get(route('orders.active'))->assertDontSee('Batalkan');
    });
});

describe('Admin Account Safeguards', function () {
    test('stops an admin from changing their own role', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => User::ROLE_MANAGEMENT,
        ])->assertSessionHasErrors('role');

        expect($admin->fresh()->isAdmin())->toBeTrue();
    });

    test('still lets an admin rename their own account', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => 'Nama Baru',
            'email' => $admin->email,
            'role' => User::ROLE_ADMIN,
        ])->assertSessionHasNoErrors();

        expect($admin->fresh()->name)->toBe('Nama Baru');
    });

    test('lets an admin change the role of another admin while one admin remains', function () {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $otherAdmin), [
            'name' => $otherAdmin->name,
            'email' => $otherAdmin->email,
            'role' => User::ROLE_STAFF,
        ])->assertSessionHasNoErrors();

        expect($otherAdmin->fresh()->isStaff())->toBeTrue();
    });
});

describe('Demo Data', function () {
    test('seeds a stock history that ends exactly at each item current stock', function () {
        $this->seed(DatabaseSeeder::class);

        expect(StockMovement::count())->toBeGreaterThanOrEqual(10);
        expect(RestockOrder::whereNull('unit_price')->count())->toBe(0);
        expect(RestockOrder::received()->count())->toBeGreaterThanOrEqual(4);
        expect(Supplier::count())->toBe(5);
        expect(Item::whereNull('supplier_id')->orWhereNull('sku')->orWhereNull('default_unit_price')->count())->toBe(0);
        expect(RestockOrder::whereNull('supplier_name')->count())->toBe(0);
        expect(StockMovement::where('type', StockMovement::TYPE_IN)->whereNotNull('restock_order_id')->exists())->toBeTrue();
        expect(StockMovement::where('user_id', User::where('email', 'staf@inventory.com')->value('id'))->exists())->toBeTrue();

        StockMovement::query()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('item_id')
            ->each(function ($movements, int $itemId): void {
                $movements->sliding(2)->each(function ($pair): void {
                    expect($pair->last()->stock_before)->toBe($pair->first()->stock_after);
                });
                expect($movements->first()->stock_before)->toBeGreaterThanOrEqual(0);
                expect($movements->last()->stock_after)->toBe(Item::find($itemId)->ready_stock);
            });

        expect(Item::pluck('updated_at')->map->toDateTimeString()->unique()->count())->toBeGreaterThan(1);
    });

    test('does not duplicate the stock history when seeded twice', function () {
        $this->seed(DatabaseSeeder::class);
        $firstCount = StockMovement::count();

        $this->seed(DatabaseSeeder::class);

        expect(StockMovement::count())->toBe($firstCount);
    });
});

describe('App Name', function () {
    test('uses the configured app name on login and in the sidebar', function () {
        config(['app.name' => 'Nama Demo Magang']);
        $admin = User::factory()->admin()->create();

        $this->get(route('login'))->assertSee('Nama Demo Magang');
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('Nama Demo Magang')
            ->assertDontSee('HotelVentory');
    });
});

describe('Stock Flow Chart', function () {
    test('sums stock in and out per day for the last seven days', function () {
        $admin = User::factory()->admin()->create();

        $this->travelTo(now()->subDays(8));
        StockMovement::factory()->in()->create(['quantity' => 9]);
        $this->travelBack();

        $this->travelTo(now()->subDays(3));
        StockMovement::factory()->out()->create(['quantity' => 4]);
        $this->travelBack();

        StockMovement::factory()->in()->create(['quantity' => 5]);
        StockMovement::factory()->out()->create(['quantity' => 2]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stockFlow', function ($stockFlow): bool {
                return $stockFlow->count() === 7
                    && $stockFlow->last()['date']->isToday()
                    && $stockFlow->last()['in'] === 5
                    && $stockFlow->last()['out'] === 2
                    && $stockFlow->sum('in') === 5
                    && $stockFlow->sum('out') === 6
                    && $stockFlow->firstWhere(fn (array $day): bool => $day['date']->isSameDay(now()->subDays(3)))['out'] === 4;
            });
    });

    test('shows the chart with a legend and an accessible table to admin and management', function () {
        StockMovement::factory()->in()->create(['quantity' => 7]);

        foreach ([User::factory()->admin()->create(), User::factory()->management()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Stok Masuk & Keluar')
                ->assertSee('7 hari terakhir')
                ->assertSee('data-stock-flow-table', false);
        }
    });
});

describe('Order Pricing', function () {
    test('stores the unit price and computes the order total', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create(['name' => 'Kopi Demo', 'unit' => 'pack']);

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 4,
            'unit_price' => 285000,
            'order_date' => '2026-11-11',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order = RestockOrder::whereBelongsTo($item)->sole();
        expect($order->unit_price)->toBe(285000);
        expect($order->totalPrice())->toBe(1140000);

        expect(ActivityLog::where('action', ActivityLog::ACTION_CREATE_ORDER)->sole()->description)
            ->toContain('Rp 285.000')
            ->toContain('Rp 1.140.000');
    });

    test('rejects a missing or invalid unit price', function (mixed $invalidPrice) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create();

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 4,
            'unit_price' => $invalidPrice,
            'order_date' => '2026-11-11',
        ])->assertSessionHasErrors('unit_price');

        expect(RestockOrder::count())->toBe(0);
    })->with([
        'missing' => [null],
        'negative' => [-1],
        'not a number' => ['mahal'],
        'decimal' => [1500.5],
    ]);

    test('shows unit price, order total, order day and the grand total of active orders', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['qty_ordered' => 4, 'unit_price' => 285000, 'order_date' => '2026-11-04', 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['qty_ordered' => 10, 'unit_price' => 95000, 'order_date' => '2026-11-05', 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('orders.active'))
            ->assertOk()
            ->assertSee('Rp 285.000')
            ->assertSee('Rp 1.140.000')
            ->assertSee('Rp 950.000')
            ->assertSee('Rabu, 04 Nov 2026')
            ->assertSee('Total 2 order')
            ->assertSee('Rp 2.090.000');
    });

    test('describes the order date in whole days', function () {
        $admin = User::factory()->admin()->create();
        $this->travelTo(now()->setTime(23, 30));
        RestockOrder::factory()->create(['order_date' => today()->toDateString(), 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['order_date' => today()->subDay()->toDateString(), 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['order_date' => today()->subDays(3)->toDateString(), 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('orders.active'))
            ->assertOk()
            ->assertSee('Hari ini')
            ->assertSee('Kemarin')
            ->assertSee('3 hari lalu')
            ->assertDontSee('jam yang lalu');
    });

    test('shows a dash for orders without a price and leaves them out of the total', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['qty_ordered' => 3, 'unit_price' => null, 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['qty_ordered' => 10, 'unit_price' => 95000, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('orders.active'))
            ->assertOk()
            ->assertSee('Belum ada harga')
            ->assertSee('Rp 950.000');
    });

    test('shows the value of active orders on the dashboard', function () {
        $management = User::factory()->management()->create();
        RestockOrder::factory()->create(['qty_ordered' => 4, 'unit_price' => 285000, 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['qty_ordered' => 10, 'unit_price' => 95000, 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['qty_ordered' => 1, 'unit_price' => 999000, 'status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($management)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 2.090.000')
            ->assertSee('Rp 1.140.000');
    });
});

describe('Order History', function () {
    test('lists received and active orders with the overall totals', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['name' => 'Barang Sudah Datang'])->id,
            'qty_ordered' => 4,
            'unit_price' => 100000,
            'status' => RestockOrder::STATUS_RECEIVED,
            'received_at' => now(),
        ]);
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['name' => 'Barang Masih Dipesan'])->id,
            'qty_ordered' => 2,
            'unit_price' => 50000,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->get(route('orders.history'))
            ->assertOk()
            ->assertViewIs('orders.history')
            ->assertSee('Barang Sudah Datang')
            ->assertSee('Barang Masih Dipesan')
            ->assertSee('Diterima')
            ->assertSee('Rp 500.000')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['orders'] === 2 && $totals['quantity'] === 6 && $totals['amount'] === 500000);
    });

    test('filters by status and month and totals only the filtered orders', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['name' => 'Order Oktober'])->id,
            'qty_ordered' => 3,
            'unit_price' => 10000,
            'order_date' => '2026-10-15',
            'status' => RestockOrder::STATUS_RECEIVED,
        ]);
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->create(['name' => 'Order November'])->id,
            'qty_ordered' => 5,
            'unit_price' => 20000,
            'order_date' => '2026-11-03',
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->get(route('orders.history', ['month' => '2026-10']))
            ->assertOk()
            ->assertSee('Order Oktober')
            ->assertDontSee('Order November')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['orders'] === 1 && $totals['amount'] === 30000);

        $this->actingAs($admin)->get(route('orders.history', ['status' => RestockOrder::STATUS_ORDERED]))
            ->assertOk()
            ->assertSee('Order November')
            ->assertDontSee('Order Oktober')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['amount'] === 100000);
    });

    test('totals every filtered order, not only the visible page', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->count(30)->create(['qty_ordered' => 1, 'unit_price' => 1000, 'status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($admin)->get(route('orders.history'))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->count() === 25)
            ->assertViewHas('totals', fn (array $totals): bool => $totals['orders'] === 30 && $totals['amount'] === 30000);
    });

    test('counts orders without a price separately', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['qty_ordered' => 2, 'unit_price' => null, 'status' => RestockOrder::STATUS_RECEIVED]);
        RestockOrder::factory()->create(['qty_ordered' => 1, 'unit_price' => 7000, 'status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($admin)->get(route('orders.history'))
            ->assertOk()
            ->assertSee('1 order belum ada harga')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['amount'] === 7000 && $totals['unpriced'] === 1);
    });

    test('lets management read the order history and blocks staff', function () {
        RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs(User::factory()->management()->create())->get(route('orders.history'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('orders.history'))->assertForbidden();
    });
});

describe('Receipt Photo', function () {
    test('lets staff confirm an arrival with a photo and a note', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 10, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($staff)->patch(route('restock-orders.receive', $order), [
            'receipt_photo' => UploadedFile::fake()->image('bukti.jpg', 1200, 900),
            'receipt_note' => 'Satu karton penyok',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_RECEIVED);
        expect($order->receipt_note)->toBe('Satu karton penyok');
        expect($order->receipt_photo_path)->not->toBeNull();
        Storage::disk('local')->assertExists($order->receipt_photo_path);
        expect($item->fresh()->ready_stock)->toBe(12);
        expect(ActivityLog::where('action', ActivityLog::ACTION_RECEIVE_ORDER)->sole()->description)->toContain('foto bukti');
    });

    test('refuses to confirm an arrival without a valid photo', function (mixed $invalidPhoto) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => $invalidPhoto])
            ->assertSessionHasErrors('receipt_photo');

        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_ORDERED);
        expect($item->fresh()->ready_stock)->toBe(2);
        expect(Storage::disk('local')->allFiles())->toBeEmpty();
    })->with([
        'missing' => [fn () => null],
        'a pdf' => [fn () => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')],
        'too large' => [fn () => UploadedFile::fake()->image('besar.jpg')->size(6000)],
    ]);

    test('does not keep a photo for an order that was already received', function () {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($admin)
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertSessionHas('status', 'Order ini sudah dikonfirmasi datang sebelumnya.');

        expect(Storage::disk('local')->allFiles())->toBeEmpty();
    });

    test('shows the receipt photo to signed in users and links it from the order history', function () {
        Storage::disk('local')->put('receipt-photos/bukti.jpg', 'isi-foto');
        $order = RestockOrder::factory()->create([
            'status' => RestockOrder::STATUS_RECEIVED,
            'received_at' => now(),
            'receipt_photo_path' => 'receipt-photos/bukti.jpg',
            'receipt_note' => 'Diterima lengkap',
        ]);

        foreach ([User::factory()->admin()->create(), User::factory()->management()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('restock-orders.receipt-photo', $order))->assertOk();
            $this->actingAs($viewer)->get(route('orders.history'))
                ->assertSee(route('restock-orders.receipt-photo', $order))
                ->assertSee('Diterima lengkap');
        }
    });

    test('hides the receipt photo from guests and returns not found without a photo', function () {
        $orderWithoutPhoto = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED]);

        $this->get(route('restock-orders.receipt-photo', $orderWithoutPhoto))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('restock-orders.receipt-photo', $orderWithoutPhoto))
            ->assertNotFound();
    });
});

describe('Suppliers', function () {
    test('lets admin add, edit and delete a supplier while items keep existing', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'PT Kopi Nusantara',
            'contact_person' => 'Bu Rina',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Raya Kuta No. 8, Bali',
        ])->assertRedirect(route('suppliers.index'))->assertSessionHasNoErrors();

        $supplier = Supplier::where('name', 'PT Kopi Nusantara')->sole();
        $item = Item::factory()->create(['supplier_id' => $supplier->id]);

        $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'name' => 'PT Kopi Nusantara Jaya',
            'phone' => '+62 361 123456',
        ])->assertSessionHasNoErrors();
        expect($supplier->fresh()->name)->toBe('PT Kopi Nusantara Jaya');

        $this->actingAs($admin)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('PT Kopi Nusantara Jaya')
            ->assertSee('+62 361 123456');

        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))->assertSessionHasNoErrors();
        $this->assertModelMissing($supplier);
        expect($item->fresh()->supplier_id)->toBeNull();
    });

    test('validates supplier details', function (array $payload, string $field) {
        $admin = User::factory()->admin()->create();
        Supplier::factory()->create(['name' => 'Supplier Lama']);

        $this->actingAs($admin)->post(route('suppliers.store'), $payload)->assertSessionHasErrors($field);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'duplicate name' => [['name' => 'Supplier Lama'], 'name'],
        'letters in phone' => [['name' => 'Baru', 'phone' => 'telepon saya'], 'phone'],
    ]);

    test('keeps the supplier menu and actions admin only', function () {
        $supplier = Supplier::factory()->create();

        foreach ([User::factory()->management()->create(), User::factory()->staff()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('suppliers.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('suppliers.store'), ['name' => 'X'])->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('suppliers.destroy', $supplier))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertSee(route('suppliers.index'));
    });
});

describe('Item Details', function () {
    test('saves code, supplier, purchase price, storage location and notes for a new item', function () {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['name' => 'CV Susu Segar']);

        $this->actingAs($admin)->post(route('items.store'), [
            'sku' => 'BEV-009',
            'name' => 'Susu UHT 1L',
            'unit' => 'karton',
            'ready_stock' => 4,
            'min_stock' => 2,
            'supplier_id' => $supplier->id,
            'default_unit_price' => 215000,
            'storage_location' => 'Chiller Dapur · Rak 2',
            'notes' => 'Simpan di bawah 4°C',
        ])->assertSessionHasNoErrors();

        $item = Item::where('sku', 'BEV-009')->sole();
        expect($item->supplier_id)->toBe($supplier->id);
        expect($item->default_unit_price)->toBe(215000);
        expect($item->storage_location)->toBe('Chiller Dapur · Rak 2');
        expect($item->notes)->toBe('Simpan di bawah 4°C');

        $this->actingAs($admin)->get(route('items.index'))
            ->assertSee('BEV-009')
            ->assertSee('CV Susu Segar')
            ->assertSee('Chiller Dapur · Rak 2');
    });

    test('rejects a duplicate item code but allows keeping the same code on edit', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['sku' => 'COF-001']);
        $payload = ['name' => 'Barang', 'unit' => 'pcs', 'ready_stock' => 1, 'min_stock' => 1, 'sku' => 'COF-001'];

        $this->actingAs($admin)->post(route('items.store'), $payload)->assertSessionHasErrors('sku');
        $this->actingAs($admin)->put(route('items.update', $item), $payload)->assertSessionHasNoErrors();
    });

    test('records the supplier on the order and remembers the latest purchase price', function () {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['name' => 'PT Roastery Demo']);
        $item = Item::factory()->lowStock()->create(['supplier_id' => $supplier->id, 'default_unit_price' => 250000]);

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 3,
            'unit_price' => 275000,
            'order_date' => '2026-11-11',
        ])->assertSessionHasNoErrors();

        expect(RestockOrder::whereBelongsTo($item)->sole()->supplier_name)->toBe('PT Roastery Demo');
        expect($item->fresh()->default_unit_price)->toBe(275000);

        $this->actingAs($admin)->get(route('orders.history'))->assertSee('PT Roastery Demo');
    });
});

describe('Order Cancellation Options', function () {
    test('keeps a genuinely cancelled order in the history with its reason, outside the totals', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create(['name' => 'Barang Batal Supplier']);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 5, 'unit_price' => 10000, 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['qty_ordered' => 1, 'unit_price' => 7000, 'status' => RestockOrder::STATUS_RECEIVED]);

        $this->actingAs($admin)
            ->patch(route('restock-orders.cancel', $order), ['reason' => 'Supplier kehabisan stok'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_CANCELLED);
        expect($order->cancel_reason)->toBe('Supplier kehabisan stok');
        expect($order->cancelled_by)->toBe($admin->id);
        expect($order->cancelled_at)->not->toBeNull();
        expect(Item::needsRestock()->whereKey($item->id)->exists())->toBeTrue();
        expect(ActivityLog::where('action', ActivityLog::ACTION_CANCEL_ORDER)->sole()->description)->toContain('Supplier kehabisan stok');

        $this->actingAs($admin)->get(route('orders.active'))
            ->assertViewHas('orders', fn ($orders): bool => $orders->doesntContain('id', $order->id));
        $this->actingAs($admin)->get(route('orders.history'))
            ->assertSee('Barang Batal Supplier')
            ->assertSee('Dibatalkan')
            ->assertSee('Supplier kehabisan stok')
            ->assertSee('1 order dibatalkan')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['orders'] === 1 && $totals['amount'] === 7000);

        $this->actingAs($admin)->get(route('orders.history', ['status' => RestockOrder::STATUS_CANCELLED]))
            ->assertSee('Barang Batal Supplier');
    });

    test('requires a reason for a genuine cancellation', function () {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->patch(route('restock-orders.cancel', $order), ['reason' => ''])->assertSessionHasErrors('reason');

        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_ORDERED);
    });

    test('only cancels orders that are still on order', function (string $status) {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create(['status' => $status]);

        $this->actingAs($admin)->patch(route('restock-orders.cancel', $order), ['reason' => 'Coba batal'])->assertSessionHasErrors('order');
        $this->actingAs($admin)->delete(route('restock-orders.destroy', $order))->assertSessionHasErrors('order');

        $this->assertModelExists($order);
        expect($order->fresh()->status)->toBe($status);
    })->with([RestockOrder::STATUS_RECEIVED, RestockOrder::STATUS_CANCELLED]);

    test('lets only admin cancel an order', function () {
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_ORDERED]);

        foreach ([User::factory()->staff()->create(), User::factory()->management()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->patch(route('restock-orders.cancel', $order), ['reason' => 'x'])->assertForbidden();
        }
    });

    test('offers both cancellation choices on the active orders page', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('orders.active'))
            ->assertSee('Salah input / tidak sengaja')
            ->assertSee('Order memang dibatalkan');
    });
});

describe('Revert Order Receipt', function () {
    test('lets admin undo a wrongly confirmed arrival', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 3]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 10, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($staff)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')]);
        $photoPath = $order->fresh()->receipt_photo_path;
        expect($item->fresh()->ready_stock)->toBe(13);

        $this->actingAs($admin)
            ->patch(route('restock-orders.revert-receipt', $order), ['note' => 'Yang datang order lain'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_ORDERED);
        expect($order->received_at)->toBeNull();
        expect($order->received_by)->toBeNull();
        expect($order->receipt_photo_path)->toBeNull();
        Storage::disk('local')->assertMissing($photoPath);
        expect($item->fresh()->ready_stock)->toBe(3);

        $movement = StockMovement::where('restock_order_id', $order->id)->sole();
        expect($movement->voided_at)->not->toBeNull();
        expect($movement->voided_by)->toBe($admin->id);
        expect(ActivityLog::where('action', ActivityLog::ACTION_REVERT_RECEIPT)->sole()->description)->toContain('Yang datang order lain');
    });

    test('refuses to undo an arrival whose stock was already used', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 4]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 10, 'status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);

        $this->actingAs($admin)->patch(route('restock-orders.revert-receipt', $order))->assertSessionHasErrors('order');

        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_RECEIVED);
        expect($item->fresh()->ready_stock)->toBe(4);
    });

    test('refuses to undo an arrival when the item already has another active order', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 20]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 10, 'status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);
        RestockOrder::factory()->create(['item_id' => $item->id, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->patch(route('restock-orders.revert-receipt', $order))->assertSessionHasErrors('order');

        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_RECEIVED);
    });

    test('lets only admin undo an arrival and offers it in the order history', function () {
        $order = RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);

        foreach ([User::factory()->staff()->create(), User::factory()->management()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->patch(route('restock-orders.revert-receipt', $order))->assertForbidden();
        }

        $this->actingAs(User::factory()->management()->create())->get(route('orders.history'))->assertDontSee('Batalkan penerimaan');
        $this->actingAs(User::factory()->admin()->create())->get(route('orders.history'))->assertSee('Batalkan penerimaan');
    });
});

describe('Stock Movement Corrections', function () {
    test('lets staff void their own stock taken today as a mistake', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);
        $this->actingAs($staff)->post(route('items.stock-out.store', $item), ['quantity' => 4]);
        $movement = StockMovement::sole();

        $this->actingAs($staff)
            ->patch(route('stock-movements.resolve', $movement), ['resolution' => 'mistake', 'note' => 'Salah pilih barang'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(10);
        $movement->refresh();
        expect($movement->voided_at)->not->toBeNull();
        expect($movement->voided_by)->toBe($staff->id);
        expect($movement->void_reason)->toBe('Salah pilih barang');
        expect(ActivityLog::where('action', ActivityLog::ACTION_VOID_MOVEMENT)->exists())->toBeTrue();

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertViewHas('stockFlow', fn ($stockFlow): bool => $stockFlow->sum('out') === 0);
        $this->actingAs($staff)->get(route('stock-movements.index'))
            ->assertSee('Dibatalkan')
            ->assertSee('Salah pilih barang');
    });

    test('records goods brought back as a partial return without erasing the original', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 10, 'unit' => 'botol']);
        $this->actingAs($staff)->post(route('items.stock-out.store', $item), ['quantity' => 5]);
        $taken = StockMovement::sole();

        $this->actingAs($staff)
            ->patch(route('stock-movements.resolve', $taken), ['resolution' => 'returned', 'returned_quantity' => 2, 'note' => 'Sisa event'])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(7);
        expect($taken->fresh()->voided_at)->toBeNull();
        $return = StockMovement::where('returned_from_id', $taken->id)->sole();
        expect($return->type)->toBe(StockMovement::TYPE_IN);
        expect($return->quantity)->toBe(2);
        expect($return->note)->toContain('Sisa event');

        $this->actingAs($staff)
            ->patch(route('stock-movements.resolve', $taken), ['resolution' => 'returned', 'returned_quantity' => 4])
            ->assertSessionHasErrors('returned_quantity');

        $this->actingAs($staff)
            ->patch(route('stock-movements.resolve', $taken), ['resolution' => 'mistake'])
            ->assertSessionHasErrors('movement');

        expect($item->fresh()->ready_stock)->toBe(7);
    });

    test('lets admin void a stock in mistake only while the stock is still there', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 2]);
        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 5]);
        $stockIn = StockMovement::sole();

        $this->actingAs($admin)->patch(route('stock-movements.resolve', $stockIn), ['resolution' => 'returned', 'returned_quantity' => 1])
            ->assertSessionHasErrors('resolution');

        $item->update(['ready_stock' => 3]);
        $this->actingAs($admin)->patch(route('stock-movements.resolve', $stockIn), ['resolution' => 'mistake'])
            ->assertSessionHasErrors('movement');
        expect($stockIn->fresh()->voided_at)->toBeNull();

        $item->update(['ready_stock' => 7]);
        $this->actingAs($admin)->patch(route('stock-movements.resolve', $stockIn), ['resolution' => 'mistake'])
            ->assertSessionHasNoErrors();
        expect($item->fresh()->ready_stock)->toBe(2);
    });

    test('refuses order arrivals and already voided movements', function () {
        $admin = User::factory()->admin()->create();
        $fromOrder = StockMovement::factory()->in()->create(['restock_order_id' => RestockOrder::factory()->create(['status' => RestockOrder::STATUS_RECEIVED])->id]);
        $voided = StockMovement::factory()->out()->create(['voided_at' => now(), 'voided_by' => $admin->id]);

        $this->actingAs($admin)->patch(route('stock-movements.resolve', $fromOrder), ['resolution' => 'mistake'])->assertSessionHasErrors('movement');
        $this->actingAs($admin)->patch(route('stock-movements.resolve', $voided), ['resolution' => 'mistake'])->assertSessionHasErrors('movement');
    });

    test('limits staff to their own movements from today and blocks management', function () {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $othersMovement = StockMovement::factory()->out()->create(['user_id' => $otherStaff->id]);
        $this->travelTo(now()->subDay());
        $yesterdaysMovement = StockMovement::factory()->out()->create(['user_id' => $staff->id]);
        $this->travelBack();

        $this->actingAs($staff)->patch(route('stock-movements.resolve', $othersMovement), ['resolution' => 'mistake'])->assertForbidden();
        $this->actingAs($staff)->patch(route('stock-movements.resolve', $yesterdaysMovement), ['resolution' => 'mistake'])->assertForbidden();
        $this->actingAs(User::factory()->management()->create())->patch(route('stock-movements.resolve', $othersMovement), ['resolution' => 'mistake'])->assertForbidden();

        expect($othersMovement->fresh()->voided_at)->toBeNull();
        expect($yesterdaysMovement->fresh()->voided_at)->toBeNull();
    });
});

describe('Stock Integrity', function () {
    test('records the initial stock of a new item as a movement', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('items.store'), [
            'name' => 'Barang Baru', 'unit' => 'pcs', 'ready_stock' => 7, 'min_stock' => 2,
        ])->assertSessionHasNoErrors();

        $movement = StockMovement::sole();
        expect($movement->source)->toBe(StockMovement::SOURCE_INITIAL);
        expect($movement->type)->toBe(StockMovement::TYPE_IN);
        expect($movement->quantity)->toBe(7);
        expect($movement->stock_before)->toBe(0);
        expect($movement->stock_after)->toBe(7);
    });

    test('does not record a movement for a new item without stock', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('items.store'), ['name' => 'Kosong', 'unit' => 'pcs', 'ready_stock' => 0, 'min_stock' => 2]);

        expect(StockMovement::count())->toBe(0);
    });

    test('ignores a stock value sent through the item edit form', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);

        $this->actingAs($admin)->put(route('items.update', $item), [
            'name' => 'Nama Baru', 'unit' => 'pcs', 'ready_stock' => 99, 'min_stock' => 4,
        ])->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(10);
        expect($item->fresh()->name)->toBe('Nama Baru');
        expect(StockMovement::count())->toBe(0);

        $this->actingAs($admin)->get(route('items.index'))->assertDontSee('name="ready_stock" type="number" min="0" class="mt-1 block w-full" x-model', false);
    });

    test('no longer exposes a direct stock edit endpoint', function () {
        expect(Route::has('items.update-stock'))->toBeFalse();
    });

    test('tags movements by their source', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 3, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($staff)->post(route('items.stock-out.store', $item), ['quantity' => 4]);
        $this->actingAs($staff)->patch(route('stock-movements.resolve', StockMovement::sole()), ['resolution' => 'returned', 'returned_quantity' => 1]);
        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 2]);
        $this->actingAs($staff)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')]);

        expect(StockMovement::orderBy('id')->pluck('source')->all())->toBe([
            StockMovement::SOURCE_MANUAL, StockMovement::SOURCE_RETURN, StockMovement::SOURCE_MANUAL, StockMovement::SOURCE_ORDER,
        ]);
    });
});

describe('Stock Opname', function () {
    test('records only the differences between the physical count and the system stock', function () {
        $admin = User::factory()->admin()->create();
        $short = Item::factory()->create(['name' => 'Barang Kurang', 'ready_stock' => 10, 'unit' => 'pack']);
        $over = Item::factory()->create(['name' => 'Barang Lebih', 'ready_stock' => 4]);
        $same = Item::factory()->create(['name' => 'Barang Sama', 'ready_stock' => 6]);
        $skipped = Item::factory()->create(['name' => 'Barang Dilewati', 'ready_stock' => 3]);

        $this->actingAs($admin)
            ->from(route('stock-opname.index'))
            ->post(route('stock-opname.store'), [
                'note' => 'Opname mingguan',
                'counts' => [$short->id => 7, $over->id => 5, $same->id => 6, $skipped->id => ''],
            ])
            ->assertRedirect(route('stock-opname.index'))
            ->assertSessionHasNoErrors();

        expect($short->fresh()->ready_stock)->toBe(7);
        expect($over->fresh()->ready_stock)->toBe(5);
        expect($same->fresh()->ready_stock)->toBe(6);
        expect($skipped->fresh()->ready_stock)->toBe(3);

        $movements = StockMovement::orderBy('id')->get();
        expect($movements)->toHaveCount(2);
        expect($movements[0]->source)->toBe(StockMovement::SOURCE_OPNAME);
        expect($movements[0]->type)->toBe(StockMovement::TYPE_OUT);
        expect($movements[0]->quantity)->toBe(3);
        expect($movements[0]->note)->toBe('Opname mingguan');
        expect($movements[1]->type)->toBe(StockMovement::TYPE_IN);
        expect($movements[1]->quantity)->toBe(1);
        expect(ActivityLog::where('action', ActivityLog::ACTION_STOCK_OPNAME)->count())->toBe(2);

        $this->actingAs($admin)->get(route('stock-movements.index'))->assertSee('Penyesuaian opname');
    });

    test('tells the admin when nothing differs', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 6]);

        $this->actingAs($admin)->post(route('stock-opname.store'), ['counts' => [$item->id => 6]])
            ->assertSessionHas('status', 'Semua stok fisik sesuai sistem. Tidak ada penyesuaian.');

        expect(StockMovement::count())->toBe(0);
    });

    test('rejects invalid counts', function (mixed $count) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 6]);

        $this->actingAs($admin)->post(route('stock-opname.store'), ['counts' => [$item->id => $count]])
            ->assertSessionHasErrors("counts.{$item->id}");

        expect($item->fresh()->ready_stock)->toBe(6);
    })->with(['negative' => [-1], 'text' => ['banyak'], 'decimal' => [2.5]]);

    test('shows the opname page to admin only', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create(['name' => 'Barang Dihitung', 'ready_stock' => 6]);

        $this->actingAs($admin)->get(route('stock-opname.index'))
            ->assertOk()
            ->assertViewIs('items.stock-opname')
            ->assertSee('Barang Dihitung')
            ->assertSee('Simpan Hasil Opname');

        foreach ([User::factory()->staff()->create(), User::factory()->management()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('stock-opname.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('stock-opname.store'), ['counts' => []])->assertForbidden();
        }
    });
});

describe('Archive Items', function () {
    test('archives an item instead of deleting it and keeps its history', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Barang Lama', 'ready_stock' => 5]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 2, 'unit_price' => 1000, 'status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'item_name' => 'Barang Lama']);

        $this->actingAs($admin)
            ->patch(route('items.archive', $item))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item->refresh();
        expect($item->archived_at)->not->toBeNull();
        $this->assertModelExists($order);
        expect(StockMovement::where('item_id', $item->id)->count())->toBe(1);
        expect(ActivityLog::where('action', ActivityLog::ACTION_ARCHIVE_ITEM)->sole()->item_id)->toBe($item->id);

        $this->actingAs($admin)->get(route('items.index'))->assertViewHas('items', fn ($items): bool => $items->doesntContain('id', $item->id));
        $this->actingAs($admin)->get(route('items.index', ['archived' => 1]))->assertViewHas('items', fn ($items): bool => $items->contains('id', $item->id))->assertSee('Aktifkan');
        $this->actingAs($admin)->get(route('orders.history'))->assertSee('Barang Lama');
        $this->actingAs($admin)->get(route('stock-movements.index'))->assertSee('Barang Lama');
    });

    test('leaves archived items out of every count, list and order flow', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create(['name' => 'Kategori Arsip']);
        $archived = Item::factory()->outOfStock()->create(['name' => 'Barang Arsip', 'category_id' => $category->id, 'archived_at' => now()]);
        Item::factory()->create(['name' => 'Barang Aktif', 'ready_stock' => 8, 'category_id' => $category->id]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['items_count'] === 1 && $stats['out_of_stock_count'] === 0 && $stats['needs_order_count'] === 0)
            ->assertDontSee('Barang Arsip');

        foreach (['orders.needs-order', 'orders.out-of-stock', 'items.stock-in', 'stock-opname.index'] as $page) {
            $this->actingAs($admin)->get(route($page))->assertDontSee('Barang Arsip');
        }
        $this->actingAs($admin)->get(route('categories.index'))->assertSee('1 barang');

        $this->actingAs($admin)->post(route('items.restock-orders.store', $archived), ['qty_ordered' => 1, 'unit_price' => 1, 'order_date' => '2026-11-14'])->assertSessionHasErrors('qty_ordered');
        $this->actingAs($admin)->post(route('items.stock-in.store', $archived), ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->actingAs($staff)->post(route('items.stock-out.store', $archived), ['quantity' => 1])->assertSessionHasErrors('quantity');
        expect(RestockOrder::count())->toBe(0);
        expect(StockMovement::count())->toBe(0);
    });

    test('refuses to archive an item that still has an active order', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create();
        RestockOrder::factory()->create(['item_id' => $item->id, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->patch(route('items.archive', $item))->assertSessionHasErrors('item');

        expect($item->fresh()->archived_at)->toBeNull();
    });

    test('restores an archived item', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Barang Kembali', 'archived_at' => now()]);

        $this->actingAs($admin)->patch(route('items.restore', $item))->assertSessionHasNoErrors();

        expect($item->fresh()->archived_at)->toBeNull();
        expect(ActivityLog::where('action', ActivityLog::ACTION_RESTORE_ITEM)->exists())->toBeTrue();
        $this->actingAs($admin)->get(route('items.index'))->assertSee('Barang Kembali');
    });

    test('keeps archiving and restoring admin only', function () {
        $item = Item::factory()->create();
        $archived = Item::factory()->create(['archived_at' => now()]);

        foreach ([User::factory()->staff()->create(), User::factory()->management()->create()] as $nonAdmin) {
            $this->actingAs($nonAdmin)->patch(route('items.archive', $item))->assertForbidden();
            $this->actingAs($nonAdmin)->patch(route('items.restore', $archived))->assertForbidden();
        }

        expect(Route::has('items.destroy'))->toBeFalse();
    });
});

describe('Usage Forecast', function () {
    test('averages real consumption over the last 30 days and estimates when stock runs out', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 12, 'created_at' => now()->subDays(60)]);
        $other = Item::factory()->create(['ready_stock' => 12, 'created_at' => now()->subDays(60)]);

        $this->travelTo(now()->subDays(40));
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 100, 'user_id' => $staff->id]);
        $this->travelBack();
        $this->travelTo(now()->subDays(10));
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 30, 'user_id' => $staff->id]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 30, 'user_id' => $staff->id, 'source' => StockMovement::SOURCE_OPNAME]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 30, 'user_id' => $staff->id, 'voided_at' => now()]);
        StockMovement::factory()->in()->create(['item_id' => $item->id, 'quantity' => 30, 'user_id' => $staff->id]);
        StockMovement::factory()->out()->create(['item_id' => $other->id, 'quantity' => 15, 'user_id' => $staff->id]);
        $this->travelBack();

        $forecasted = Item::withDailyUsage()->findOrFail($item->id);
        expect($forecasted->averageDailyUsage())->toBe(1.0);
        expect($forecasted->daysUntilEmpty())->toBe(12);

        $quiet = Item::withDailyUsage()->findOrFail(Item::factory()->create(['ready_stock' => 5])->id);
        expect($quiet->averageDailyUsage())->toBe(0.0);
        expect($quiet->daysUntilEmpty())->toBeNull();

        $tight = Item::factory()->create(['ready_stock' => 1, 'created_at' => now()->subDays(60)]);
        StockMovement::factory()->out()->create(['item_id' => $tight->id, 'quantity' => 90, 'user_id' => $staff->id]);
        $tight = Item::withDailyUsage()->findOrFail($tight->id);
        expect($tight->daysUntilEmpty())->toBe(0);
        expect($tight->forecastLabel())->toBe('Kurang dari 1 hari lagi');
        expect($tight->shortForecastLabel())->toBe('< 1 hari');
    });

    test('uses the item age when it is younger than the window', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 20, 'created_at' => now()->subDays(4)]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 8, 'user_id' => $staff->id]);

        expect(Item::withDailyUsage()->findOrFail($item->id)->averageDailyUsage())->toBe(2.0);
    });

    test('recommends an order that covers two weeks of usage plus the minimum stock', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 4, 'min_stock' => 5, 'created_at' => now()->subDays(60)]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 60, 'user_id' => $staff->id]);
        RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 3, 'status' => RestockOrder::STATUS_ORDERED]);

        // 2/day × 14 days = 28, + min 5, − stock 4, − incoming 3 = 26
        expect(Item::withDailyUsage()->findOrFail($item->id)->recommendedOrderQty())->toBe(26);

        $noHistory = Item::factory()->create(['ready_stock' => 1, 'min_stock' => 5]);
        expect(Item::withDailyUsage()->findOrFail($noHistory->id)->recommendedOrderQty())->toBe(9);
    });

    test('shows the forecast on the item list and prefills the suggested order quantity', function () {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['name' => 'Barang Cepat Habis', 'ready_stock' => 6, 'min_stock' => 2, 'created_at' => now()->subDays(60)]);
        StockMovement::factory()->out()->create(['item_id' => $item->id, 'quantity' => 60, 'user_id' => $staff->id]);
        Item::factory()->create(['name' => 'Barang Diam', 'ready_stock' => 6]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('±3 hari lagi')
            ->assertSee('2/hari')
            ->assertSee('Belum ada data pemakaian')
            ->assertSee('suggested_qty: 24', false);

        $this->actingAs($admin)->get(route('orders.needs-order'))->assertOk();
    });

    test('lists items that will run out within a week on the dashboard for admin and management', function () {
        $staff = User::factory()->staff()->create();
        $soon = Item::factory()->create(['name' => 'Habis Lusa', 'ready_stock' => 4, 'min_stock' => 1, 'created_at' => now()->subDays(60)]);
        $later = Item::factory()->create(['name' => 'Habis Bulan Depan', 'ready_stock' => 60, 'min_stock' => 1, 'created_at' => now()->subDays(60)]);
        $empty = Item::factory()->outOfStock()->create(['name' => 'Sudah Kosong', 'created_at' => now()->subDays(60)]);
        foreach ([$soon, $later, $empty] as $target) {
            StockMovement::factory()->out()->create(['item_id' => $target->id, 'quantity' => 60, 'user_id' => $staff->id]);
        }

        foreach ([User::factory()->admin()->create(), User::factory()->management()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Akan Habis Minggu Ini')
                ->assertSee('Habis Lusa')
                ->assertSee('±2 hari')
                ->assertViewHas('runningOutItems', fn ($items): bool => $items->pluck('name')->all() === ['Habis Lusa']);
        }
    });
});

describe('Order Arrival Estimate', function () {
    test('stores the expected arrival date and rejects one before the order date', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create();

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 5, 'unit_price' => 1000, 'order_date' => '2026-11-14', 'expected_date' => '2026-11-13',
        ])->assertSessionHasErrors('expected_date');

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 5, 'unit_price' => 1000, 'order_date' => '2026-11-14', 'expected_date' => '2026-11-17',
        ])->assertSessionHasNoErrors();

        expect(RestockOrder::sole()->expected_date->toDateString())->toBe('2026-11-17');
    });

    test('flags active orders past their expected date as late and shows it everywhere', function () {
        $admin = User::factory()->admin()->create();
        $management = User::factory()->management()->create();
        $late = RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Telat'])->id, 'order_date' => today()->subDays(6), 'expected_date' => today()->subDays(3), 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Tepat'])->id, 'order_date' => today(), 'expected_date' => today()->addDays(2), 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Tanpa Estimasi'])->id, 'order_date' => today()->subDays(10), 'expected_date' => null, 'status' => RestockOrder::STATUS_ORDERED]);
        RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Sudah Datang'])->id, 'expected_date' => today()->subDays(9), 'status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);

        expect($late->isLate())->toBeTrue();
        expect($late->daysLate())->toBe(3);

        foreach ([$admin, $management] as $viewer) {
            $this->actingAs($viewer)->get(route('orders.active'))
                ->assertOk()
                ->assertSee('Terlambat 3 hari')
                ->assertSee('Perkiraan datang')
                ->assertSeeInOrder(['Order Telat', 'Order Tepat']);

            $this->actingAs($viewer)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('1 terlambat')
                ->assertSee('Terlambat 3 hari');
        }

        $this->actingAs($admin)->get(route('orders.history'))->assertSee('Terlambat 3 hari');
    });

    test('does not flag an order expected today or with no estimate', function () {
        $order = RestockOrder::factory()->create(['expected_date' => today(), 'status' => RestockOrder::STATUS_ORDERED]);
        $noEstimate = RestockOrder::factory()->create(['expected_date' => null, 'status' => RestockOrder::STATUS_ORDERED]);

        expect($order->isLate())->toBeFalse();
        expect($noEstimate->isLate())->toBeFalse();
    });
});

describe('Partial Receipts', function () {
    test('receives part of an order, keeps it open and completes it on the second delivery', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 2, 'needs_manual_order' => true]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 20, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($staff)->patch(route('restock-orders.receive', $order), [
            'quantity' => 12, 'receipt_photo' => UploadedFile::fake()->image('satu.jpg'), 'receipt_note' => 'Kiriman pertama',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_ORDERED);
        expect($order->qty_received)->toBe(12);
        expect($order->remainingQty())->toBe(8);
        expect($item->fresh()->ready_stock)->toBe(14);
        expect($item->fresh()->activeOrderQty())->toBe(8);
        $first = StockMovement::sole();
        expect($first->quantity)->toBe(12);
        expect($first->receipt_photo_path)->not->toBeNull();
        expect($first->receipt_note)->toBe('Kiriman pertama');

        $this->actingAs($staff)->get(route('orders.active'))->assertSee('Diterima 12 / 20')->assertSee('+8');

        $this->actingAs($staff)->patch(route('restock-orders.receive', $order), [
            'quantity' => 8, 'receipt_photo' => UploadedFile::fake()->image('dua.jpg'),
        ])->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_RECEIVED);
        expect($order->qty_received)->toBe(20);
        expect($item->fresh()->ready_stock)->toBe(22);
        expect($item->fresh()->needs_manual_order)->toBeFalse();
        expect(StockMovement::count())->toBe(2);
        expect(Storage::disk('local')->allFiles('receipt-photos'))->toHaveCount(2);

        $this->actingAs(User::factory()->admin()->create())->get(route('orders.history'))
            ->assertSee('Diterima 2 kali')
            ->assertSee('Kiriman pertama')
            ->assertSee(route('stock-movements.receipt-photo', $first));
    });

    test('rejects a delivery larger than what is still outstanding or without a quantity', function (mixed $quantity) {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 0]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 10, 'qty_received' => 4, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), [
            'quantity' => $quantity, 'receipt_photo' => UploadedFile::fake()->image('x.jpg'),
        ])->assertSessionHasErrors('quantity');

        expect($order->fresh()->qty_received)->toBe(4);
        expect($item->fresh()->ready_stock)->toBe(0);
        expect(Storage::disk('local')->allFiles('receipt-photos'))->toBeEmpty();
    })->with(['too many' => [7], 'zero' => [0], 'missing' => [null]]);

    test('reverts only the latest delivery of a partially received order', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 0]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 20, 'status' => RestockOrder::STATUS_ORDERED]);
        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['quantity' => 12, 'receipt_photo' => UploadedFile::fake()->image('satu.jpg')]);
        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['quantity' => 8, 'receipt_photo' => UploadedFile::fake()->image('dua.jpg')]);
        [$first, $second] = StockMovement::orderBy('id')->get();

        $this->actingAs($admin)->patch(route('restock-orders.revert-receipt', $order))->assertSessionHasNoErrors();

        $order->refresh();
        expect($order->status)->toBe(RestockOrder::STATUS_ORDERED);
        expect($order->qty_received)->toBe(12);
        expect($item->fresh()->ready_stock)->toBe(12);
        expect($second->fresh()->voided_at)->not->toBeNull();
        expect($first->fresh()->voided_at)->toBeNull();
        Storage::disk('local')->assertMissing($second->receipt_photo_path);
        Storage::disk('local')->assertExists($first->receipt_photo_path);
        expect($order->receipt_photo_path)->toBe($first->receipt_photo_path);

        $this->actingAs($admin)->patch(route('restock-orders.revert-receipt', $order))->assertSessionHasNoErrors();
        expect($order->fresh()->qty_received)->toBe(0);
        expect($item->fresh()->ready_stock)->toBe(0);
        expect($order->fresh()->receipt_photo_path)->toBeNull();

        $this->actingAs($admin)->patch(route('restock-orders.revert-receipt', $order))->assertSessionHasErrors('order');
    });

    test('blocks removing a partially received order as a mistake but allows a real cancellation', function () {
        $admin = User::factory()->admin()->create();
        $order = RestockOrder::factory()->create(['qty_ordered' => 10, 'qty_received' => 4, 'unit_price' => 1000, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->delete(route('restock-orders.destroy', $order))->assertSessionHasErrors('order');
        $this->assertModelExists($order);

        $this->actingAs($admin)->patch(route('restock-orders.cancel', $order), ['reason' => 'Sisanya tidak dikirim'])->assertSessionHasNoErrors();
        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_CANCELLED);

        $this->actingAs($admin)->get(route('orders.history'))
            ->assertSee('Diterima 4 dari 10')
            ->assertViewHas('totals', fn (array $totals): bool => $totals['quantity'] === 4 && $totals['amount'] === 4000 && $totals['cancelled'] === 1);
    });

    test('counts only the outstanding quantity as incoming on the dashboard', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['qty_ordered' => 10, 'qty_received' => 4, 'unit_price' => 1000, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertViewHas('stats', fn (array $stats): bool => $stats['active_orders_qty'] === 6 && $stats['active_orders_value'] === 6000);
    });

    test('serves a receipt photo by movement to signed in users only', function () {
        Storage::disk('local')->put('receipt-photos/m.jpg', 'foto');
        $movement = StockMovement::factory()->in()->create(['receipt_photo_path' => 'receipt-photos/m.jpg']);

        $this->get(route('stock-movements.receipt-photo', $movement))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->management()->create())->get(route('stock-movements.receipt-photo', $movement))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('stock-movements.receipt-photo', StockMovement::factory()->out()->create()))->assertNotFound();
    });
});

describe('Expiry Dates', function () {
    test('stores an expiry date on manual stock in and on order receipts', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 0]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 3, 'status' => RestockOrder::STATUS_ORDERED]);

        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 2, 'expires_at' => today()->addDays(10)->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['quantity' => 3, 'receipt_photo' => UploadedFile::fake()->image('b.jpg'), 'expires_at' => today()->addDays(4)->toDateString()])->assertSessionHasNoErrors();

        expect(StockMovement::orderBy('id')->pluck('expires_at')->map(fn ($date) => $date->toDateString())->all())
            ->toBe([today()->addDays(10)->toDateString(), today()->addDays(4)->toDateString()]);

        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 1, 'expires_at' => today()->subDay()->toDateString()])->assertSessionHasErrors('expires_at');
        $this->actingAs($admin)->get(route('stock-movements.index'))->assertSee('Kedaluwarsa '.today()->addDays(4)->translatedFormat('d M Y'));
    });

    test('warns on the dashboard about stock expiring within a week or already expired', function () {
        $admin = User::factory()->admin()->create();
        $soon = Item::factory()->create(['name' => 'Susu Segar', 'ready_stock' => 5]);
        $expired = Item::factory()->create(['name' => 'Krim Lama', 'ready_stock' => 2]);
        $fine = Item::factory()->create(['name' => 'Kopi Awet', 'ready_stock' => 9]);
        $gone = Item::factory()->outOfStock()->create(['name' => 'Sudah Habis']);
        StockMovement::factory()->in()->create(['item_id' => $soon->id, 'item_name' => 'Susu Segar', 'expires_at' => today()->addDays(3)]);
        StockMovement::factory()->in()->create(['item_id' => $soon->id, 'item_name' => 'Susu Segar', 'expires_at' => today()->addDays(30)]);
        StockMovement::factory()->in()->create(['item_id' => $expired->id, 'item_name' => 'Krim Lama', 'expires_at' => today()->subDays(2)]);
        StockMovement::factory()->in()->create(['item_id' => $fine->id, 'item_name' => 'Kopi Awet', 'expires_at' => today()->addDays(60)]);
        StockMovement::factory()->in()->create(['item_id' => $gone->id, 'item_name' => 'Sudah Habis', 'expires_at' => today()->addDay()]);
        StockMovement::factory()->in()->create(['item_id' => $fine->id, 'item_name' => 'Kopi Awet', 'expires_at' => today()->addDay(), 'voided_at' => now()]);

        foreach ([$admin, User::factory()->management()->create()] as $viewer) {
            $this->actingAs($viewer)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Mendekati Kedaluwarsa')
                ->assertSeeInOrder(['Krim Lama', 'Susu Segar'])
                ->assertSee('Sudah kedaluwarsa 2 hari')
                ->assertSee('3 hari lagi')
                ->assertViewHas('expiringBatches', fn ($batches): bool => $batches->pluck('item_name')->all() === ['Krim Lama', 'Susu Segar']);
        }
    });
});

describe('Stock In Price', function () {
    test('records an optional purchase price on manual stock in and remembers it on the item', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 0, 'default_unit_price' => 1000]);

        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 4, 'unit_price' => 2500])->assertSessionHasNoErrors();
        expect(StockMovement::sole()->unit_price)->toBe(2500);
        expect($item->fresh()->default_unit_price)->toBe(2500);

        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 1])->assertSessionHasNoErrors();
        expect(StockMovement::latest('id')->first()->unit_price)->toBeNull();
        expect($item->fresh()->default_unit_price)->toBe(2500);

        $this->actingAs($admin)->post(route('items.stock-in.store', $item), ['quantity' => 1, 'unit_price' => -5])->assertSessionHasErrors('unit_price');
        $this->actingAs($admin)->get(route('stock-movements.index'))->assertSee('Rp 2.500');
    });
});

describe('Change Own Password', function () {
    test('lets every role change their own password with the current one', function (string $role) {
        $user = User::factory()->{$role}()->create(['password' => 'password']);

        $this->actingAs($user)->get(route('account.password.edit'))->assertOk()->assertSee('Ganti Kata Sandi');

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'password', 'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru',
        ])->assertRedirect(route('account.password.edit'))->assertSessionHasNoErrors();

        expect(Hash::check('rahasia-baru', $user->fresh()->password))->toBeTrue();
    })->with(['admin', 'management', 'staff']);

    test('rejects a wrong current password, a mismatch and a too short password', function (array $payload, string $field) {
        $user = User::factory()->management()->create(['password' => 'password']);

        $this->actingAs($user)->put(route('account.password.update'), $payload)->assertSessionHasErrors($field);
        expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    })->with([
        'wrong current' => [['current_password' => 'salah', 'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'], 'current_password'],
        'mismatch' => [['current_password' => 'password', 'password' => 'rahasia-baru', 'password_confirmation' => 'beda'], 'password'],
        'short' => [['current_password' => 'password', 'password' => 'abc', 'password_confirmation' => 'abc'], 'password'],
    ]);

    test('links to the password page from the sidebar for signed in users', function () {
        $this->get(route('account.password.edit'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->staff()->create())->get(route('items.stock-out'))->assertSee(route('account.password.edit'));
    });
});

describe('CSV Export', function () {
    test('exports the filtered order history as an excel friendly csv', function () {
        $admin = User::factory()->admin()->create();
        RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Ekspor'])->id, 'qty_ordered' => 2, 'unit_price' => 1500, 'order_date' => '2026-11-03', 'status' => RestockOrder::STATUS_RECEIVED, 'received_at' => now()]);
        RestockOrder::factory()->create(['item_id' => Item::factory()->create(['name' => 'Order Oktober'])->id, 'order_date' => '2026-10-03', 'status' => RestockOrder::STATUS_ORDERED]);

        $response = $this->actingAs($admin)->get(route('orders.history.export', ['month' => '2026-11']));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        expect($response->headers->get('content-disposition'))->toContain('riwayat-order');
        $csv = $response->streamedContent();
        expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
        expect($csv)->toContain('"Tanggal Order";Barang;Supplier;Jumlah;Diterima;Satuan;"Harga Satuan";Total;Status')
            ->toContain('Order Ekspor')->toContain(';3000;')->toContain('Diterima')
            ->not->toContain('Order Oktober');

        $this->actingAs($admin)->get(route('orders.history'))->assertSee(route('orders.history.export'));
        $this->actingAs(User::factory()->staff()->create())->get(route('orders.history.export'))->assertForbidden();
    });

    test('exports the stock history and limits staff to their own rows', function () {
        $staff = User::factory()->staff()->create(['name' => 'Staf Ekspor']);
        $other = User::factory()->staff()->create();
        StockMovement::factory()->out()->create(['user_id' => $staff->id, 'user_name' => 'Staf Ekspor', 'item_name' => 'Barang Milik Staf', 'quantity' => 3, 'note' => 'untuk lobby']);
        StockMovement::factory()->out()->create(['user_id' => $other->id, 'item_name' => 'Barang Orang Lain']);

        $csv = $this->actingAs($staff)->get(route('stock-movements.export'))->assertOk()->streamedContent();
        expect($csv)->toContain('Waktu;Barang;Jenis;Asal;Jumlah;Satuan;"Stok Sebelum";"Stok Sesudah";Oleh;Keterangan;Kedaluwarsa;Status')
            ->toContain('Barang Milik Staf')->toContain('untuk lobby')->not->toContain('Barang Orang Lain');

        $all = $this->actingAs(User::factory()->management()->create())->get(route('stock-movements.export', ['type' => 'out']))->assertOk()->streamedContent();
        expect($all)->toContain('Barang Orang Lain');
    });
});

describe('Behind A Tunnel', function () {
    test('builds links with the public https host forwarded by the tunnel', function () {
        $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo-magang.trycloudflare.com',
            'X-Forwarded-Port' => '443',
        ])->get('/login')
            ->assertOk()
            ->assertSee('action="https://demo-magang.trycloudflare.com/login"', false);
    });
});

describe('User Guide', function () {
    test('lets every role download the guide as a pdf from the sidebar', function (string $role) {
        $user = User::factory()->{$role}()->create();
        $home = $role === 'staff' ? route('items.stock-out') : route('dashboard');

        $this->actingAs($user)->get($home)->assertSee(route('guide.download'))->assertSee('Unduh Panduan');

        $response = $this->actingAs($user)->get(route('guide.download'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        expect($response->headers->get('content-disposition'))->toContain('Panduan Inventory Monitor.pdf');
        expect(file_get_contents($response->getFile()->getPathname(), length: 5))->toBe('%PDF-');
    })->with(['admin', 'management', 'staff']);

    test('keeps the guide behind login', function () {
        $this->get(route('guide.download'))->assertRedirect(route('login'));
    });
});

describe('Simplified Interface', function () {
    test('does not render stock adjustment controls in the item table', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 37]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('37')
            ->assertDontSee('name="ready_stock" value="37"', false)
            ->assertDontSee('value="increment"', false)
            ->assertDontSee('value="decrement"', false);
    });

    test('does not list categories in the sidebar', function () {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Kategori Tanpa Barang']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('categories.index'))
            ->assertDontSee('Kategori Tanpa Barang');
    });

    test('shows each item with exactly one status badge', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->outOfStock()->create();
        RestockOrder::factory()->create([
            'item_id' => $item->id,
            'qty_ordered' => 12,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('Sedang Diorder (+12)')
            ->assertDontSee('bg-rose-50 text-rose-700 border-rose-200');
    });
});

describe('Status Badge Colors', function () {
    test('renders each stock status with its semantic colors', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create(['name' => 'Ready', 'ready_stock' => 20, 'min_stock' => 5]);
        Item::factory()->lowStock()->create(['name' => 'Rendah']);
        Item::factory()->outOfStock()->create(['name' => 'Kosong']);
        RestockOrder::factory()->create([
            'item_id' => Item::factory()->outOfStock()->create(['name' => 'Dipesan'])->id,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertSee('bg-emerald-50 text-emerald-700 border-emerald-200')
            ->assertSee('bg-amber-50 text-amber-700 border-amber-200')
            ->assertSee('bg-rose-50 text-rose-700 border-rose-200')
            ->assertSee('bg-indigo-50 text-indigo-700 border-indigo-200');
    });
});

describe('Management Role Read-Only Protection', function () {
    test('blocks management user from all mutating endpoints with 403 forbidden', function () {
        $management = User::factory()->management()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 15]);

        $this->actingAs($management)->post(route('items.store'), [
            'name' => 'Forbidden Item',
            'unit' => 'pcs',
            'ready_stock' => 5,
            'min_stock' => 2,
        ])->assertForbidden();

        $this->actingAs($management)->put(route('items.update', $item), [
            'name' => 'Updated Name',
            'unit' => 'pcs',
            'ready_stock' => 5,
            'min_stock' => 2,
        ])->assertForbidden();

        $this->actingAs($management)->patch(route('items.toggle-manual-order', $item))
            ->assertForbidden();

        $this->actingAs($management)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 10,
            'order_date' => '2026-11-05',
        ])->assertForbidden();

        $this->actingAs($management)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertForbidden();

        $this->actingAs($management)->patch(route('items.archive', $item))
            ->assertForbidden();

        $this->actingAs($management)->post(route('users.store'), [
            'name' => 'Unauthorized Admin',
            'email' => 'unauthorized@inventory.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'password123',
        ])->assertForbidden();

        expect($item->fresh()->ready_stock)->toBe(10);
        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_ORDERED);
    });
});

describe('DatabaseSeeder Verification', function () {
    test('seeds admin, management, 5 master hospitality categories, and 12 hotel f&b items across all states', function () {
        $this->seed(DatabaseSeeder::class);

        expect(User::where('email', 'admin@inventory.com')->first()?->isAdmin())->toBeTrue();
        expect(User::where('role', User::ROLE_ADMIN)->count())->toBe(1);
        expect(User::where('email', 'manajemen@inventory.com')->first()?->isManagement())->toBeTrue();
        expect(User::where('email', 'staf@inventory.com')->first()?->isStaff())->toBeTrue();
        expect(Category::count())->toBe(5);
        expect(Item::count())->toBe(12);
        expect(RestockOrder::ordered()->count())->toBe(2);
        expect(ActivityLog::count())->toBe(5);
    });
});

describe('Master Data Kategori & Hospitality Item Categorization', function () {
    test('allows admin to create, update, and delete master categories and assign items to categories', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('categories.store'), [
            'code' => 'cof',
            'name' => 'Coffee & Espresso Bar',
            'description' => 'Biji kopi arabika hotel',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('code', 'COF')->firstOrFail();
        expect($category->name)->toBe('Coffee & Espresso Bar');

        // Create item under this category
        $this->actingAs($admin)->post(route('items.store'), [
            'category_id' => $category->id,
            'name' => 'House Blend Arabika Gayo 1Kg',
            'unit' => 'pack',
            'ready_stock' => 15,
            'min_stock' => 5,
        ])->assertRedirect();

        $item = Item::where('name', 'House Blend Arabika Gayo 1Kg')->firstOrFail();
        expect($item->category_id)->toBe($category->id);

        // Update category
        $this->actingAs($admin)->put(route('categories.update', $category), [
            'code' => 'ESP',
            'name' => 'Specialty Espresso & Coffee',
            'description' => 'Updated description',
        ])->assertRedirect(route('categories.index'));

        expect($category->fresh()->code)->toBe('ESP');

        // Delete category (item remains with null category_id)
        $this->actingAs($admin)->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        expect($item->fresh()->category_id)->toBeNull();
    });
});

describe('Admin Track Record & User Account Management', function () {
    test('records separate on-duty admin accounts in activity logs and item updated_by across shifts', function () {
        $adminA = User::factory()->admin()->create(['name' => 'Admin A (Budi)']);
        $adminB = User::factory()->admin()->create(['name' => 'Admin B (Siti)']);

        // 1. Admin A creates item on morning duty
        $this->actingAs($adminA)->post(route('items.store'), [
            'name' => 'Kertas Thermal 58mm',
            'unit' => 'roll',
            'ready_stock' => 10,
            'min_stock' => 5,
        ])->assertRedirect();

        $item = Item::where('name', 'Kertas Thermal 58mm')->firstOrFail();
        expect($item->updated_by)->toBe($adminA->id);

        // 2. Admin B logs in on afternoon duty and adds stock
        $this->actingAs($adminB)->post(route('items.stock-in.store', $item), ['quantity' => 1])->assertRedirect();

        expect($item->fresh()->updated_by)->toBe($adminB->id);

        $stockLog = ActivityLog::where('action', ActivityLog::ACTION_STOCK_IN)->firstOrFail();
        expect($stockLog->user_id)->toBe($adminB->id);
        expect($stockLog->stock_before)->toBe(10);
        expect($stockLog->stock_after)->toBe(11);
    });

    test('allows admin to create, update, and delete user accounts and prevents self-deletion', function () {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin']);

        // Create new on-duty admin account
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Admin C (Rizky)',
            'email' => 'admin.c@inventory.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'password123',
        ])->assertRedirect();

        $newUser = User::where('email', 'admin.c@inventory.com')->firstOrFail();
        expect($newUser->name)->toBe('Admin C (Rizky)');
        expect($newUser->isAdmin())->toBeTrue();

        // Update user account
        $this->actingAs($admin)->put(route('users.update', $newUser), [
            'name' => 'Admin C (Rizky - Shift Malam)',
            'email' => 'admin.c@inventory.com',
            'role' => User::ROLE_MANAGEMENT,
            'password' => '',
        ])->assertRedirect();

        $newUser->refresh();
        expect($newUser->name)->toBe('Admin C (Rizky - Shift Malam)');
        expect($newUser->isManagement())->toBeTrue();

        // Prevent self-deletion
        $this->actingAs($admin)->delete(route('users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Delete another user account
        $this->actingAs($admin)->delete(route('users.destroy', $newUser))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    });
});

describe('Extended Business Flows (Waste, Batch PO, Expiry Clear, Invoice Price, Master Audit & Item Card)', function () {
    test('records waste stock out separately from outlet consumption so daily usage forecast stays accurate', function () {
        $staff = User::factory()->staff()->create();
        $item = Item::factory()->create(['ready_stock' => 20, 'min_stock' => 5, 'created_at' => now()->subDays(30)]);

        // Real outlet consumption: 6 units
        $this->actingAs($staff)->post(route('items.stock-out.store', $item), [
            'quantity' => 6,
            'reason' => 'usage',
            'note' => 'Coffee Bar Lobby',
        ])->assertSessionHasNoErrors();

        // Spoilage / Waste: 4 units
        $this->actingAs($staff)->post(route('items.stock-out.store', $item), [
            'quantity' => 4,
            'reason' => 'waste',
            'note' => 'Kedaluwarsa',
        ])->assertSessionHasNoErrors();

        $item = Item::withDailyUsage()->findOrFail($item->id);
        expect($item->ready_stock)->toBe(10);
        // Only the 6 outlet units count towards usageInWindow, not the 4 waste units
        expect($item->usageInWindow())->toBe(6);

        $wasteMovement = StockMovement::where('source', StockMovement::SOURCE_WASTE)->sole();
        expect($wasteMovement->sourceLabel())->toBe('Rusak / Kedaluwarsa');
        expect(ActivityLog::where('action', ActivityLog::ACTION_WASTE_STOCK)->exists())->toBeTrue();
    });

    test('creates batch restock orders for multiple items per supplier', function () {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['name' => 'CV Prima Dairy']);
        $itemA = Item::factory()->lowStock()->create(['supplier_id' => $supplier->id, 'default_unit_price' => 150000]);
        $itemB = Item::factory()->outOfStock()->create(['supplier_id' => $supplier->id, 'default_unit_price' => 200000]);

        $this->actingAs($admin)->post(route('orders.batch.store'), [
            'item_ids' => [$itemA->id, $itemB->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect(RestockOrder::ordered()->count())->toBe(2);
        expect(RestockOrder::where('item_id', $itemA->id)->sole()->unit_price)->toBe(150000);
        expect(RestockOrder::where('item_id', $itemB->id)->sole()->unit_price)->toBe(200000);
    });

    test('clears an expiring batch when marked as consumed so it leaves the dashboard warning', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Susu UHT', 'ready_stock' => 10]);
        $batch = StockMovement::factory()->in()->create([
            'item_id' => $item->id,
            'item_name' => 'Susu UHT',
            'expires_at' => today()->addDays(2),
        ]);

        $this->actingAs($admin)->get(route('dashboard'))->assertSee('Susu UHT');

        $this->actingAs($admin)
            ->patch(route('stock-movements.clear-expiry', $batch))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        expect($batch->fresh()->expiry_cleared_at)->not->toBeNull();
        expect(ActivityLog::where('action', ActivityLog::ACTION_CLEAR_EXPIRY)->exists())->toBeTrue();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertViewHas('expiringBatches', fn ($batches): bool => $batches->isEmpty());
    });

    test('updates unit price from the actual supplier invoice when confirming order arrival', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 2, 'default_unit_price' => 100000]);
        $order = RestockOrder::factory()->create([
            'item_id' => $item->id,
            'qty_ordered' => 5,
            'unit_price' => 100000,
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), [
            'quantity' => 5,
            'unit_price' => 115000,
            'receipt_photo' => UploadedFile::fake()->image('nota.jpg'),
        ])->assertSessionHasNoErrors();

        expect($order->fresh()->unit_price)->toBe(115000);
        expect($order->fresh()->totalPrice())->toBe(575000);
        expect($item->fresh()->default_unit_price)->toBe(115000);
        expect(StockMovement::sole()->unit_price)->toBe(115000);
    });

    test('renders the detailed stock card page for an item', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Arabika Gayo Spesial', 'sku' => 'COF-777', 'ready_stock' => 12]);
        StockMovement::factory()->in()->create(['item_id' => $item->id, 'item_name' => $item->name, 'quantity' => 12]);

        $this->actingAs($admin)->get(route('items.show', $item))
            ->assertOk()
            ->assertViewIs('items.show')
            ->assertSee('Kartu Stok: Arabika Gayo Spesial')
            ->assertSee('COF-777')
            ->assertSee('Riwayat Keluar-Masuk Stok');
    });

    test('computes inventory asset valuation and 30-day outlet consumption on the dashboard', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10, 'default_unit_price' => 50000]);

        StockMovement::factory()->out()->create([
            'item_id' => $item->id,
            'source' => StockMovement::SOURCE_MANUAL,
            'quantity' => 4,
            'note' => 'Coffee Bar Lobby',
        ]);
        StockMovement::factory()->out()->create([
            'item_id' => $item->id,
            'source' => StockMovement::SOURCE_WASTE,
            'quantity' => 2,
            'note' => 'Rusak',
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('inventoryValuation', 500000)
            ->assertSee('Pemakaian per Outlet (30 Hari Terakhir)')
            ->assertSee('Coffee Bar Lobby')
            ->assertSee('4 unit');
    });

    test('exports master items as an excel-friendly csv with asset valuation and supports item sorting', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create([
            'name' => 'Kopi Gayo',
            'sku' => 'COF-001',
            'ready_stock' => 10,
            'default_unit_price' => 200000,
        ]);

        $this->actingAs($admin)->get(route('items.index', ['sort' => 'value_desc']))
            ->assertOk()
            ->assertSee('Aset: Rp 2.000.000');

        $response = $this->actingAs($admin)->get(route('items.export'));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
        expect($csv)->toContain('Kopi Gayo')->toContain('COF-001')->toContain('2000000');
    });

    test('filters stock movements by source and calculates total waste loss value', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Susu UHT', 'default_unit_price' => 25000]);

        StockMovement::factory()->out()->create([
            'item_id' => $item->id,
            'item_name' => 'Susu UHT',
            'source' => StockMovement::SOURCE_WASTE,
            'quantity' => 3,
            'note' => 'Kedaluwarsa',
        ]);
        StockMovement::factory()->out()->create([
            'item_id' => $item->id,
            'item_name' => 'Susu UHT',
            'source' => StockMovement::SOURCE_MANUAL,
            'quantity' => 5,
            'note' => 'Main Kitchen',
        ]);

        $this->actingAs($admin)->get(route('stock-movements.index', ['source' => StockMovement::SOURCE_WASTE]))
            ->assertOk()
            ->assertViewHas('wasteSummary', [
                'count' => 1,
                'quantity' => 3,
                'value' => 75000,
            ])
            ->assertSee('Rp 75.000')
            ->assertSee('Kedaluwarsa')
            ->assertDontSee('Main Kitchen');
    });

    test('aggregates supplier order spend and active or late order counts on the suppliers page', function () {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['name' => 'PT Kopi Nusantara']);
        $item = Item::factory()->create(['supplier_id' => $supplier->id]);

        RestockOrder::factory()->create([
            'item_id' => $item->id,
            'supplier_name' => 'PT Kopi Nusantara',
            'qty_ordered' => 10,
            'unit_price' => 100000,
            'status' => RestockOrder::STATUS_RECEIVED,
            'received_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('PT Kopi Nusantara')
            ->assertSee('Rp 1.000.000')
            ->assertSee('1 selesai');
    });

    test('reschedules the expected delivery date of an active order and logs the change', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Gula Aren Cair']);
        $order = RestockOrder::factory()->create([
            'item_id' => $item->id,
            'order_date' => today()->subDays(2)->toDateString(),
            'expected_date' => today()->subDay()->toDateString(),
            'status' => RestockOrder::STATUS_ORDERED,
        ]);

        $newEta = today()->addDays(3)->toDateString();

        $this->actingAs($admin)->patch(route('restock-orders.update-expected-date', $order), [
            'expected_date' => $newEta,
            'note' => 'Pengiriman mundur karena hujan',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($order->fresh()->expected_date->toDateString())->toBe($newEta);
        expect(ActivityLog::where('action', ActivityLog::ACTION_RESCHEDULE_ORDER)->exists())->toBeTrue();
    });

    test('filters order history and csv export by supplier name', function () {
        $admin = User::factory()->admin()->create();
        $itemA = Item::factory()->create(['name' => 'Kopi Arabika']);
        $itemB = Item::factory()->create(['name' => 'Susu Fresh Milk']);

        RestockOrder::factory()->create([
            'item_id' => $itemA->id,
            'supplier_name' => 'PT Roastery Nusantara',
            'qty_ordered' => 5,
            'unit_price' => 100000,
            'status' => RestockOrder::STATUS_RECEIVED,
            'received_at' => now(),
        ]);
        RestockOrder::factory()->create([
            'item_id' => $itemB->id,
            'supplier_name' => 'CV Dairy Bali',
            'qty_ordered' => 10,
            'unit_price' => 50000,
            'status' => RestockOrder::STATUS_RECEIVED,
            'received_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('orders.history', ['supplier' => 'PT Roastery Nusantara']))
            ->assertOk()
            ->assertSee('Kopi Arabika')
            ->assertDontSee('Susu Fresh Milk');

        $csv = $this->actingAs($admin)->get(route('orders.history.export', ['supplier' => 'PT Roastery Nusantara']))
            ->assertOk()
            ->streamedContent();

        expect($csv)->toContain('Kopi Arabika')->not->toContain('Susu Fresh Milk');
    });

    test('filters activity logs by action type and exports the audit trail as csv', function () {
        $admin = User::factory()->admin()->create(['name' => 'Admin Audit']);

        ActivityLog::create([
            'user_id' => $admin->id,
            'item_name' => 'Sirup Vanilla',
            'action' => ActivityLog::ACTION_WASTE_STOCK,
            'description' => 'Mencatat 2 botol pecah',
        ]);
        ActivityLog::create([
            'user_id' => $admin->id,
            'item_name' => 'Bubuk Matcha',
            'action' => ActivityLog::ACTION_CREATE_ITEM,
            'description' => 'Menambahkan barang baru',
        ]);

        $this->actingAs($admin)->get(route('activity-logs.index', ['action' => ActivityLog::ACTION_WASTE_STOCK]))
            ->assertOk()
            ->assertSee('Sirup Vanilla')
            ->assertDontSee('Bubuk Matcha');

        $response = $this->actingAs($admin)->get(route('activity-logs.export', ['action' => ActivityLog::ACTION_WASTE_STOCK]));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
        expect($csv)->toContain('Sirup Vanilla')->not->toContain('Bubuk Matcha');
    });

    test('computes passive 30-day zero-usage items and their tied-up asset value on the items index', function () {
        $admin = User::factory()->admin()->create();
        $passiveItem = Item::factory()->create([
            'name' => 'Barang Mengendap',
            'ready_stock' => 10,
            'default_unit_price' => 80000,
        ]);
        $activeItem = Item::factory()->create([
            'name' => 'Barang Aktif',
            'ready_stock' => 10,
            'default_unit_price' => 50000,
        ]);
        StockMovement::factory()->out()->create([
            'item_id' => $activeItem->id,
            'source' => StockMovement::SOURCE_MANUAL,
            'quantity' => 3,
        ]);

        $this->actingAs($admin)->get(route('items.index'))
            ->assertOk()
            ->assertViewHas('passiveCount', 1)
            ->assertViewHas('passiveAssetValue', 800000)
            ->assertSee('1 pasif (30 hr)');
    });
});
