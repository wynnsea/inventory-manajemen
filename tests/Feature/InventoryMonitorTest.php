<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

describe('Authentication', function () {
    test('renders the login view on the root url for guests', function () {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Masuk ke Dashboard');
    });

    test('offers quick fill buttons for the admin and management demo accounts', function () {
        config(['app.demo_login' => true]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk sebagai')
            ->assertSee('admin@inventory.com')
            ->assertSee('manajemen@inventory.com')
            ->assertDontSee('staf@inventory.com');
    });

    test('hides the quick fill buttons when demo login is disabled', function () {
        config(['app.demo_login' => false]);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Masuk sebagai')
            ->assertDontSee('manajemen@inventory.com');
    });

    test('redirects a signed in user from the root url to the dashboard', function () {
        $this->actingAs(User::factory()->management()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    });

    test('signs in with valid credentials', function () {
        $admin = User::factory()->admin()->create(['email' => 'admin@inventory.com', 'password' => 'password']);

        $this->post('/login', ['email' => 'admin@inventory.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    });

    test('rejects a wrong password', function () {
        User::factory()->create(['email' => 'admin@inventory.com', 'password' => 'password']);

        $this->from('/login')
            ->post('/login', ['email' => 'admin@inventory.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    test('logs out and returns to the login page', function () {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    });

    test('uses the configured app name on login and in the sidebar', function () {
        config(['app.name' => 'Nama Demo Magang']);

        $this->get(route('login'))->assertSee('Nama Demo Magang');
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertSee('Nama Demo Magang');
    });
});

describe('Dashboard', function () {
    test('calculates the kpi stats including the value of active orders', function () {
        $admin = User::factory()->admin()->create();
        Item::factory()->create(['ready_stock' => 20, 'min_stock' => 5]);
        Item::factory()->lowStock()->create();
        Item::factory()->outOfStock()->create();
        $orderedItem = Item::factory()->outOfStock()->create();
        RestockOrder::factory()->create(['item_id' => $orderedItem->id, 'qty_ordered' => 10, 'unit_price' => 25000]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['items_count'] === 4
                && $stats['ready_count'] === 2
                && $stats['out_of_stock_count'] === 2
                && $stats['needs_order_count'] === 2
                && $stats['active_orders_count'] === 1
                && $stats['active_orders_qty'] === 10
                && $stats['active_orders_value'] === 250000)
            ->assertSee('Rp 250.000');
    });

    test('splits every item into one stock condition for the donut chart', function () {
        Item::factory()->create(['ready_stock' => 20, 'min_stock' => 5]);
        Item::factory()->create(['ready_stock' => 5, 'min_stock' => 5]);
        Item::factory()->create(['ready_stock' => 2, 'min_stock' => 5]);
        Item::factory()->create(['ready_stock' => 0, 'min_stock' => 5]);
        Item::factory()->create(['ready_stock' => 0, 'min_stock' => 0]);

        $this->actingAs(User::factory()->management()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('stockHealth', ['safe' => 1, 'low' => 2, 'empty' => 2])
            ->assertSee('Kondisi Stok');
    });

    test('shows the items to order to admin and only out of stock items to management', function () {
        $lowItem = Item::factory()->lowStock()->create(['name' => 'Barang Menipis']);
        $emptyItem = Item::factory()->outOfStock()->create(['name' => 'Barang Kosong']);

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertViewHas('priorityItems', fn ($items): bool => $items->pluck('id')->sort()->values()->all() === collect([$lowItem->id, $emptyItem->id])->sort()->values()->all())
            ->assertSee('Perlu Diorder')
            ->assertSee('suggested_qty:', false);

        $this->actingAs(User::factory()->management()->create())->get(route('dashboard'))
            ->assertViewHas('priorityItems', fn ($items): bool => $items->pluck('id')->all() === [$emptyItem->id])
            ->assertDontSee('suggested_qty:', false)
            ->assertDontSee('Tambah Barang Baru');
    });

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
            ->assertSee('Stok Masuk & Keluar')
            ->assertViewHas('stockFlow', fn ($stockFlow): bool => $stockFlow->count() === 7
                && $stockFlow->last()['date']->isToday()
                && $stockFlow->last()['in'] === 5
                && $stockFlow->last()['out'] === 2
                && $stockFlow->sum('in') === 5
                && $stockFlow->sum('out') === 6);
    });

    test('turns on live refresh only for management', function () {
        $this->actingAs(User::factory()->management()->create())->get(route('dashboard'))
            ->assertSee('data-live-refresh', false);

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertDontSee('data-live-refresh', false);
    });

    test('reports the latest data change to signed in users only', function () {
        $this->getJson(route('live.last-updated'))->assertUnauthorized();

        $management = User::factory()->management()->create();
        $before = $this->actingAs($management)->getJson(route('live.last-updated'))->json('last_updated_at');

        $this->travel(5)->minutes();
        Item::factory()->create();

        $after = $this->actingAs($management)->getJson(route('live.last-updated'))->json('last_updated_at');
        expect($after)->not->toBe($before);
    });
});

describe('Data Barang', function () {
    test('lists items with their status for every role', function (string $role) {
        Item::factory()->create(['name' => 'Kopi Ready', 'ready_stock' => 20]);
        Item::factory()->outOfStock()->create(['name' => 'Susu Kosong']);

        $this->actingAs(User::factory()->{$role}()->create())->get(route('items.index'))
            ->assertOk()
            ->assertSee('Kopi Ready')
            ->assertSee('Susu Kosong')
            ->assertSee('Stok Habis');
    })->with(['admin', 'management']);

    test('lets admin create, edit and delete an item', function () {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin)->post(route('items.store'), [
            'category_id' => $category->id,
            'name' => 'Gula Aren Cair',
            'unit' => 'botol',
            'ready_stock' => 12,
            'min_stock' => 4,
        ])->assertSessionHasNoErrors();

        $item = Item::where('name', 'Gula Aren Cair')->sole();
        expect($item->category_id)->toBe($category->id)
            ->and($item->ready_stock)->toBe(12)
            ->and($item->updated_by)->toBe($admin->id);

        $this->actingAs($admin)->put(route('items.update', $item), [
            'category_id' => '',
            'name' => 'Gula Aren Cair 1L',
            'unit' => 'botol',
            'ready_stock' => 9,
            'min_stock' => 3,
            'needs_manual_order' => '1',
        ])->assertSessionHasNoErrors();

        $item->refresh();
        expect($item->name)->toBe('Gula Aren Cair 1L')
            ->and($item->category_id)->toBeNull()
            ->and($item->ready_stock)->toBe(9)
            ->and($item->needs_manual_order)->toBeTrue();

        RestockOrder::factory()->create(['item_id' => $item->id]);

        $this->actingAs($admin)->delete(route('items.destroy', $item))->assertSessionHas('status');

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
        expect(RestockOrder::count())->toBe(0);
    });

    test('validates the item form', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.store'), ['name' => '', 'unit' => '', 'ready_stock' => -1, 'min_stock' => 'abc'])
            ->assertSessionHasErrors(['name', 'unit', 'ready_stock', 'min_stock']);
    });

    test('toggles the manual must order flag', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 30]);

        $this->actingAs($admin)->patch(route('items.toggle-manual-order', $item));
        expect($item->fresh()->needs_manual_order)->toBeTrue()
            ->and(Item::needsRestock()->pluck('id')->all())->toBe([$item->id]);

        $this->actingAs($admin)->patch(route('items.toggle-manual-order', $item));
        expect($item->fresh()->needs_manual_order)->toBeFalse();
    });
});

describe('Stok Masuk & Stok Keluar', function () {
    test('lists only items with stock on the stock out page', function () {
        Item::factory()->create(['name' => 'Ada Stok', 'ready_stock' => 3]);
        Item::factory()->outOfStock()->create(['name' => 'Kosong Melompong']);

        $this->actingAs(User::factory()->admin()->create())->get(route('items.stock-out'))
            ->assertOk()
            ->assertSee('Ada Stok')
            ->assertDontSee('Kosong Melompong');
    });

    test('takes stock out and records the movement', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 10]);

        $this->actingAs($admin)
            ->post(route('items.stock-out.store', $item), ['quantity' => 4, 'note' => 'Cafe Lounge'])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(6);

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_OUT)
            ->and($movement->quantity)->toBe(4)
            ->and($movement->stock_before)->toBe(10)
            ->and($movement->stock_after)->toBe(6)
            ->and($movement->note)->toBe('Cafe Lounge')
            ->and($movement->user_id)->toBe($admin->id);
    });

    test('rejects taking more than the available stock', function () {
        $item = Item::factory()->create(['ready_stock' => 3]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.stock-out.store', $item), ['quantity' => 5])
            ->assertSessionHasErrors('quantity');

        expect($item->fresh()->ready_stock)->toBe(3)
            ->and(StockMovement::count())->toBe(0);
    });

    test('adds stock in and records the movement', function () {
        $item = Item::factory()->outOfStock()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.stock-in.store', $item), ['quantity' => 7])
            ->assertSessionHasNoErrors();

        expect($item->fresh()->ready_stock)->toBe(7)
            ->and(StockMovement::sole()->type)->toBe(StockMovement::TYPE_IN);
    });

    test('rejects a quantity below one', function (mixed $quantity) {
        $item = Item::factory()->create(['ready_stock' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.stock-in.store', $item), ['quantity' => $quantity])
            ->assertSessionHasErrors('quantity');
    })->with([0, -3, 'abc', null]);
});

describe('Orders', function () {
    test('creates an order with quantity, price and date', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lowStock()->create(['name' => 'Oat Milk', 'unit' => 'karton']);

        $this->actingAs($admin)->post(route('items.restock-orders.store', $item), [
            'qty_ordered' => 8,
            'unit_price' => 52000,
            'order_date' => '2026-11-20',
        ])->assertSessionHas('status', 'Order "Oat Milk" sebanyak 8 karton dibuat (total Rp 416.000).');

        $order = RestockOrder::sole();
        expect($order->status)->toBe(RestockOrder::STATUS_ORDERED)
            ->and($order->totalPrice())->toBe(416000)
            ->and($order->order_date->toDateString())->toBe('2026-11-20')
            ->and($order->ordered_by)->toBe($admin->id)
            ->and(Item::needsRestock()->count())->toBe(0);
    });

    test('validates the order form', function () {
        $item = Item::factory()->lowStock()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.restock-orders.store', $item), ['qty_ordered' => 0, 'unit_price' => -5, 'order_date' => 'bukan-tanggal'])
            ->assertSessionHasErrors(['qty_ordered', 'unit_price', 'order_date']);
    });

    test('rejects a second order while the item still has an active one', function () {
        $item = Item::factory()->lowStock()->create();
        RestockOrder::factory()->create(['item_id' => $item->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('items.restock-orders.store', $item), ['qty_ordered' => 10, 'unit_price' => 50000, 'order_date' => '2026-11-06'])
            ->assertSessionHasErrors('qty_ordered');

        expect(RestockOrder::count())->toBe(1);
    });

    test('lists order pages for both roles', function (string $role) {
        $orderedItem = Item::factory()->outOfStock()->create(['name' => 'Decaf Beans']);
        RestockOrder::factory()->create(['item_id' => $orderedItem->id, 'qty_ordered' => 10, 'unit_price' => 165000]);
        Item::factory()->outOfStock()->create(['name' => 'Air Mineral']);

        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)->get(route('orders.active'))
            ->assertOk()
            ->assertSee('Decaf Beans')
            ->assertSee('Rp 1.650.000');

        $this->actingAs($user)->get(route('orders.out-of-stock'))
            ->assertOk()
            ->assertSee('Air Mineral')
            ->assertSee('Decaf Beans');

        $this->actingAs($user)->get(route('orders.history'))
            ->assertOk()
            ->assertSee('Decaf Beans');
    })->with(['admin', 'management']);

    test('shows the must order list to admin only', function () {
        Item::factory()->lowStock()->create(['name' => 'Sirup Vanilla']);

        $this->actingAs(User::factory()->admin()->create())->get(route('orders.needs-order'))
            ->assertOk()
            ->assertSee('Sirup Vanilla')
            ->assertSee('Buat Order');

        $this->actingAs(User::factory()->management()->create())->get(route('orders.needs-order'))
            ->assertForbidden();
    });

    test('shows the receive and delete actions on active orders to admin only', function () {
        $order = RestockOrder::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('orders.active'))
            ->assertSee('Konfirmasi Barang Datang')
            ->assertSee(str_replace('/', '\/', route('restock-orders.receive', $order)), false)
            ->assertSee(str_replace('/', '\/', route('restock-orders.destroy', $order)), false);

        $this->actingAs(User::factory()->management()->create())->get(route('orders.active'))
            ->assertOk()
            ->assertDontSee('Konfirmasi Barang Datang');
    });

    test('deletes an order that has not arrived so the item needs ordering again', function () {
        $item = Item::factory()->lowStock()->create();
        $order = RestockOrder::factory()->create(['item_id' => $item->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('restock-orders.destroy', $order))
            ->assertSessionHas('status');

        $this->assertModelMissing($order);
        expect($item->fresh()->ready_stock)->toBe(2)
            ->and(Item::needsRestock()->pluck('id')->all())->toBe([$item->id]);
    });

    test('refuses to delete an order that already arrived', function () {
        $order = RestockOrder::factory()->received()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('restock-orders.destroy', $order))
            ->assertSessionHasErrors('order');

        $this->assertModelExists($order);
    });

    test('filters the order history by status and month and totals the result', function () {
        $item = Item::factory()->create();
        RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 5, 'unit_price' => 10000, 'order_date' => '2026-10-05']);
        RestockOrder::factory()->received()->create(['item_id' => $item->id, 'qty_ordered' => 4, 'unit_price' => 20000, 'order_date' => '2026-11-02']);
        RestockOrder::factory()->received()->create(['item_id' => $item->id, 'qty_ordered' => 3, 'unit_price' => 30000, 'order_date' => '2026-11-10']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('orders.history'))
            ->assertViewHas('totals', ['orders' => 3, 'quantity' => 12, 'amount' => 220000]);

        $this->actingAs($admin)->get(route('orders.history', ['status' => RestockOrder::STATUS_RECEIVED, 'month' => '2026-11']))
            ->assertViewHas('totals', ['orders' => 2, 'quantity' => 7, 'amount' => 170000])
            ->assertViewHas('orders', fn ($orders): bool => $orders->total() === 2);
    });
});

describe('Receiving an Order', function () {
    test('adds the ordered quantity to stock and stores the photo proof', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['name' => 'Fresh Milk', 'unit' => 'karton', 'ready_stock' => 2, 'needs_manual_order' => true]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 12]);

        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), [
            'receipt_photo' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHas('status', 'Barang "Fresh Milk" (+12 karton) diterima dan masuk ke stok.');

        $order->refresh();
        $item->refresh();

        expect($order->status)->toBe(RestockOrder::STATUS_RECEIVED)
            ->and($order->received_by)->toBe($admin->id)
            ->and($order->received_at)->not->toBeNull()
            ->and($item->ready_stock)->toBe(14)
            ->and($item->needs_manual_order)->toBeFalse();

        Storage::disk('local')->assertExists($order->receipt_photo_path);

        $movement = StockMovement::sole();
        expect($movement->type)->toBe(StockMovement::TYPE_IN)
            ->and($movement->quantity)->toBe(12)
            ->and($movement->restock_order_id)->toBe($order->id);
    });

    test('requires a valid photo before receiving', function (mixed $photo) {
        $order = RestockOrder::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => $photo])
            ->assertSessionHasErrors('receipt_photo');

        expect($order->fresh()->status)->toBe(RestockOrder::STATUS_ORDERED)
            ->and(StockMovement::count())->toBe(0);
    })->with([
        'missing' => null,
        'not an image' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
        'too large' => UploadedFile::fake()->image('besar.jpg')->size(6000),
    ]);

    test('does not add stock twice when an order is confirmed again', function () {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->create(['ready_stock' => 0]);
        $order = RestockOrder::factory()->create(['item_id' => $item->id, 'qty_ordered' => 5]);

        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('a.jpg')]);
        $this->actingAs($admin)->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('b.jpg')])
            ->assertSessionHas('status', 'Order ini sudah dikonfirmasi datang sebelumnya.');

        expect($item->fresh()->ready_stock)->toBe(5)
            ->and(Storage::disk('local')->allFiles('receipt-photos'))->toHaveCount(1);
    });

    test('serves the receipt photo to signed in users and links it from the history', function () {
        $order = RestockOrder::factory()->create();
        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('restock-orders.receive', $order), ['receipt_photo' => UploadedFile::fake()->image('bukti.jpg')]);

        $management = User::factory()->management()->create();

        $this->actingAs($management)->get(route('restock-orders.receipt-photo', $order))->assertOk();
        $this->actingAs($management)->get(route('orders.history'))
            ->assertSee(route('restock-orders.receipt-photo', $order), false);

        auth()->logout();
        $this->get(route('restock-orders.receipt-photo', $order))->assertRedirect(route('login'));
    });

    test('returns not found for an order without a photo', function () {
        $order = RestockOrder::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('restock-orders.receipt-photo', $order))
            ->assertNotFound();
    });
});

describe('Categories', function () {
    test('lets admin create, update and delete a category', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('categories.store'), [
            'code' => 'cof',
            'name' => 'Coffee & Espresso Bar',
            'description' => 'Biji kopi',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('code', 'COF')->sole();
        $item = Item::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)->put(route('categories.update', $category), [
            'code' => 'ESP',
            'name' => 'Espresso',
            'description' => '',
        ])->assertRedirect(route('categories.index'));

        expect($category->fresh()->code)->toBe('ESP');

        $this->actingAs($admin)->delete(route('categories.destroy', $category))->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
        expect($item->fresh()->category_id)->toBeNull();
    });
});

describe('Accounts', function () {
    test('lets admin create, update and delete accounts but not their own', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Admin Shift Malam',
            'email' => 'admin.malam@inventory.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'password123',
        ])->assertSessionHasNoErrors();

        $newUser = User::where('email', 'admin.malam@inventory.com')->sole();

        $this->actingAs($admin)->put(route('users.update', $newUser), [
            'name' => 'Manajer F&B',
            'email' => 'admin.malam@inventory.com',
            'role' => User::ROLE_MANAGEMENT,
            'password' => '',
        ])->assertSessionHasNoErrors();

        expect($newUser->fresh()->isManagement())->toBeTrue();

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertSessionHasErrors('user');
        $this->assertModelExists($admin);

        $this->actingAs($admin)->delete(route('users.destroy', $newUser))->assertSessionHas('status');
        $this->assertModelMissing($newUser);
    });

    test('only accepts the admin and management roles', function () {
        $this->actingAs(User::factory()->admin()->create())->post(route('users.store'), [
            'name' => 'Staf',
            'email' => 'staf@inventory.com',
            'role' => 'staff',
            'password' => 'password123',
        ])->assertSessionHasErrors('role');
    });

    test('keeps at least one admin and stops admins changing their own role', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => User::ROLE_MANAGEMENT,
            'password' => '',
        ])->assertSessionHasErrors('role');

        expect($admin->fresh()->isAdmin())->toBeTrue();
    });
});

describe('Access Control', function () {
    test('blocks management from every page and action that changes data', function () {
        $management = User::factory()->management()->create();
        $item = Item::factory()->create();
        $order = RestockOrder::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($management);

        $this->get(route('items.stock-in'))->assertForbidden();
        $this->get(route('items.stock-out'))->assertForbidden();
        $this->get(route('orders.needs-order'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->post(route('items.store'), [])->assertForbidden();
        $this->put(route('items.update', $item), [])->assertForbidden();
        $this->delete(route('items.destroy', $item))->assertForbidden();
        $this->patch(route('items.toggle-manual-order', $item))->assertForbidden();
        $this->post(route('items.stock-in.store', $item), ['quantity' => 1])->assertForbidden();
        $this->post(route('items.stock-out.store', $item), ['quantity' => 1])->assertForbidden();
        $this->post(route('items.restock-orders.store', $item), [])->assertForbidden();
        $this->patch(route('restock-orders.receive', $order), [])->assertForbidden();
        $this->delete(route('restock-orders.destroy', $order))->assertForbidden();
        $this->post(route('categories.store'), [])->assertForbidden();
        $this->delete(route('categories.destroy', $category))->assertForbidden();

        expect($item->fresh()->exists)->toBeTrue()
            ->and($order->fresh()->status)->toBe(RestockOrder::STATUS_ORDERED);
    });

    test('redirects guests to the login page', function (string $routeName) {
        $this->get(route($routeName))->assertRedirect(route('login'));
    })->with(['dashboard', 'items.index', 'orders.active', 'orders.history', 'guide.download']);

    test('hides admin menu links from management', function () {
        $this->actingAs(User::factory()->management()->create())->get(route('dashboard'))
            ->assertDontSee(route('items.stock-in'))
            ->assertDontSee(route('items.stock-out'))
            ->assertDontSee(route('users.index'))
            ->assertSee(route('orders.active'))
            ->assertSee(route('orders.history'));
    });
});

describe('User Guide', function () {
    test('lets both roles download the guide pdf from the sidebar', function (string $role) {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertSee(route('guide.download'));

        $response = $this->actingAs($user)->get(route('guide.download'));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        expect(file_get_contents($response->getFile()->getPathname(), length: 5))->toBe('%PDF-');
    })->with(['admin', 'management']);
});

describe('Demo Seeder', function () {
    test('seeds two accounts, categories, items, active orders and a week of movements', function () {
        $this->seed(DatabaseSeeder::class);

        expect(User::pluck('email')->sort()->values()->all())->toBe(['admin@inventory.com', 'manajemen@inventory.com'])
            ->and(Category::count())->toBe(5)
            ->and(Item::count())->toBe(12)
            ->and(RestockOrder::ordered()->count())->toBe(2)
            ->and(RestockOrder::ordered()->whereNull('unit_price')->count())->toBe(0)
            ->and(StockMovement::where('created_at', '>=', now()->subDays(6)->startOfDay())->count())->toBeGreaterThan(10);

        $this->seed(DatabaseSeeder::class);

        expect(Item::count())->toBe(12)
            ->and(RestockOrder::count())->toBe(5);

        $this->actingAs(User::where('email', 'admin@inventory.com')->sole())->get(route('dashboard'))->assertOk();
    });
});
