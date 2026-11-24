<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'item_id',
    'item_name',
    'action',
    'description',
    'stock_before',
    'stock_after',
])]
class ActivityLog extends Model
{
    public const ACTION_CREATE_ITEM = 'create_item';

    public const ACTION_UPDATE_ITEM = 'update_item';

    public const ACTION_UPDATE_STOCK = 'update_stock';

    public const ACTION_TAKE_STOCK = 'take_stock';

    public const ACTION_STOCK_IN = 'stock_in';

    public const ACTION_FLAG_ORDER = 'flag_order';

    public const ACTION_CREATE_ORDER = 'create_order';

    public const ACTION_RECEIVE_ORDER = 'receive_order';

    public const ACTION_CANCEL_ORDER = 'cancel_order';

    public const ACTION_REMOVE_ORDER = 'remove_order';

    public const ACTION_REVERT_RECEIPT = 'revert_receipt';

    public const ACTION_VOID_MOVEMENT = 'void_movement';

    public const ACTION_RETURN_STOCK = 'return_stock';

    public const ACTION_STOCK_OPNAME = 'stock_opname';

    public const ACTION_DELETE_ITEM = 'delete_item';

    public const ACTION_ARCHIVE_ITEM = 'archive_item';

    public const ACTION_RESTORE_ITEM = 'restore_item';

    public const ACTION_WASTE_STOCK = 'waste_stock';

    public const ACTION_CLEAR_EXPIRY = 'clear_expiry';

    public const ACTION_CREATE_CATEGORY = 'create_category';

    public const ACTION_UPDATE_CATEGORY = 'update_category';

    public const ACTION_DELETE_CATEGORY = 'delete_category';

    public const ACTION_CREATE_SUPPLIER = 'create_supplier';

    public const ACTION_UPDATE_SUPPLIER = 'update_supplier';

    public const ACTION_DELETE_SUPPLIER = 'delete_supplier';

    public const ACTION_CREATE_USER = 'create_user';

    public const ACTION_UPDATE_USER = 'update_user';

    public const ACTION_DELETE_USER = 'delete_user';

    public const ACTION_RESCHEDULE_ORDER = 'reschedule_order';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_before' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    /**
     * Get the admin user who performed the action.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the associated item (if still existing).
     *
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get a human-readable label for the action type.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_CREATE_ITEM => 'Tambah Barang',
            self::ACTION_UPDATE_ITEM => 'Edit Barang',
            self::ACTION_UPDATE_STOCK => 'Update Stok',
            self::ACTION_TAKE_STOCK => 'Ambil Stok',
            self::ACTION_STOCK_IN => 'Stok Masuk',
            self::ACTION_FLAG_ORDER => 'Flag Order Manual',
            self::ACTION_CREATE_ORDER => 'Buat Order',
            self::ACTION_RECEIVE_ORDER => 'Barang Datang',
            self::ACTION_CANCEL_ORDER => 'Batal Order',
            self::ACTION_REMOVE_ORDER => 'Hapus Order (Salah Input)',
            self::ACTION_REVERT_RECEIPT => 'Batal Terima Barang',
            self::ACTION_VOID_MOVEMENT => 'Batal Stok (Salah Input)',
            self::ACTION_RETURN_STOCK => 'Pengembalian Stok',
            self::ACTION_STOCK_OPNAME => 'Stok Opname',
            self::ACTION_DELETE_ITEM => 'Hapus Barang',
            self::ACTION_ARCHIVE_ITEM => 'Nonaktifkan Barang',
            self::ACTION_RESTORE_ITEM => 'Aktifkan Barang',
            self::ACTION_WASTE_STOCK => 'Barang Rusak / Kedaluwarsa',
            self::ACTION_CLEAR_EXPIRY => 'Batch Habis Terpakai',
            self::ACTION_CREATE_CATEGORY => 'Tambah Kategori',
            self::ACTION_UPDATE_CATEGORY => 'Edit Kategori',
            self::ACTION_DELETE_CATEGORY => 'Hapus Kategori',
            self::ACTION_CREATE_SUPPLIER => 'Tambah Supplier',
            self::ACTION_UPDATE_SUPPLIER => 'Edit Supplier',
            self::ACTION_DELETE_SUPPLIER => 'Hapus Supplier',
            self::ACTION_CREATE_USER => 'Tambah Akun',
            self::ACTION_UPDATE_USER => 'Edit Akun',
            self::ACTION_DELETE_USER => 'Hapus Akun',
            self::ACTION_RESCHEDULE_ORDER => 'Ubah Estimasi Datang',
            default => 'Aktivitas',
        };
    }
}
