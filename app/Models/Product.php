<?php

namespace App\Models;

use App\Exceptions\CannotChangeProductUnitException;
use App\Exceptions\CannotDeleteProductWithMutationsException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'unit_id',
        'code',
        'name',
        'type',
        'min_stock',
        'description',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'min_stock' => 'integer',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            // Strictly enforce that services do NOT have physical stock
            if ($product->type === 'service') {
                $product->min_stock = null;
            }
        });

        static::updating(function (Product $product) {
            if ($product->isDirty('unit_id') && $product->stockMutations()->exists()) {
                throw new CannotChangeProductUnitException(
                    'Satuan dasar produk tidak dapat diubah karena produk telah memiliki riwayat transaksi mutasi stok.'
                );
            }
        });

        static::deleting(function (Product $product) {
            $reason = $product->deletionBlockerReason();
            if ($reason !== null) {
                throw new CannotDeleteProductWithMutationsException($reason);
            }
        });
    }

    /**
     * Get the human-readable reason why this product cannot be deleted, or null if safe.
     */
    public function deletionBlockerReason(): ?string
    {
        $hasStockMutations = $this->stockMutations()->exists();
        $hasSaleItems = $this->saleItems()->exists();

        if ($hasStockMutations && $hasSaleItems) {
            return 'Produk/Layanan tidak dapat dihapus karena masih memiliki riwayat mutasi persediaan dan riwayat transaksi penjualan/Bon.';
        }

        if ($hasStockMutations) {
            return 'Produk/Layanan tidak dapat dihapus karena memiliki riwayat mutasi persediaan.';
        }

        if ($hasSaleItems) {
            return 'Produk/Layanan tidak dapat dihapus karena masih memiliki riwayat transaksi penjualan atau Bon.';
        }

        return null;
    }

    /**
     * Check if product can be safely deleted (soft delete or permanent delete).
     */
    public function canBeDeleted(): bool
    {
        return $this->deletionBlockerReason() === null;
    }

    /**
     * Get the category that owns the product.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the unit that owns the product.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the stock mutations for the product.
     */
    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    /**
     * Get the sale/bon line items referencing this product.
     */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Check if product is goods (physical item).
     */
    public function isGoods(): bool
    {
        return $this->type === 'goods';
    }

    /**
     * Check if product is service (non-physical item).
     */
    public function isService(): bool
    {
        return $this->type === 'service';
    }

    /**
     * Scope for goods only.
     */
    public function scopeGoods($query)
    {
        return $query->where('type', 'goods');
    }

    /**
     * Scope for services only.
     */
    public function scopeServices($query)
    {
        return $query->where('type', 'service');
    }

    /**
     * Scope for active records.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

