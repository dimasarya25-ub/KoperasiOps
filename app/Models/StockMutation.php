<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockMutation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'unit_id',
        'supplier_id',
        'mutation_type',
        'direction',
        'quantity',
        'status',
        'reference_number',
        'batch_uuid',
        'reason',
        'notes',
        'transaction_at',
        'posted_at',
        'posted_by',
        'reversal_of_id',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'transaction_at' => 'datetime',
        'posted_at' => 'datetime',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (StockMutation $mutation) {
            if ($mutation->mutation_type === 'initial_stock' && $mutation->status === 'draft') {
                throw new \App\Exceptions\CannotDeleteInitialStockDraftException(
                    'Draft saldo awal (initial stock) tidak dapat dihapus.'
                );
            }

            if (in_array($mutation->status, ['posted', 'reversed'], true)) {
                throw new \App\Exceptions\CannotDeletePostedMutationException(
                    'Transaksi mutasi yang sudah diposting atau direverse tidak dapat dihapus.'
                );
            }
        });

        static::updating(function (StockMutation $mutation) {
            $originalStatus = $mutation->getOriginal('status');

            if ($originalStatus === 'posted') {
                $dirty = array_keys($mutation->getDirty());
                // Only status transition from posted -> reversed is allowed!
                if ($dirty !== ['status'] || $mutation->status !== 'reversed') {
                    throw new \App\Exceptions\ImmutableMutationException(
                        'Data inti transaksi yang sudah diposting bersifat mutlak dan tidak dapat diubah.'
                    );
                }
            } elseif ($originalStatus === 'reversed') {
                throw new \App\Exceptions\ImmutableMutationException(
                    'Transaksi yang sudah direverse bersifat mutlak dan tidak dapat diubah kembali.'
                );
            }
        });
    }

    /**
     * Get the product associated with this stock mutation.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the unit associated with this stock mutation.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the supplier associated with this stock mutation.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the user who created this stock mutation.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who posted this stock mutation.
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Get the original stock mutation that this record reverses.
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * Get the contra-entry stock mutation that reversed this record.
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /**
     * Scope for posted mutations.
     */
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    /**
     * Scope for draft mutations.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for reversed mutations.
     */
    public function scopeReversed($query)
    {
        return $query->where('status', 'reversed');
    }
}

