<?php

namespace App\Models;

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
                throw new \App\Exceptions\CannotChangeProductUnitException(
                    'Satuan dasar produk tidak dapat diubah karena produk telah memiliki riwayat transaksi mutasi stok.'
                );
            }
        });

        static::deleting(function (Product $product) {
            if (!$product->canBeDeleted()) {
                throw new \App\Exceptions\CannotDeleteProductWithMutationsException(
                    'Produk tidak dapat dihapus karena memiliki riwayat mutasi persediaan.'
                );
            }
        });
    }

    /**
     * Check if product can be safely deleted.
     */
    public function canBeDeleted(): bool
    {
        return !$this->stockMutations()->exists();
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

