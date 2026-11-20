<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'phone',
        'address',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (Supplier $supplier) {
            if (!$supplier->canBeDeleted()) {
                throw new \App\Exceptions\CannotDeleteSupplierWithMutationsException(
                    'Supplier tidak dapat dihapus karena memiliki riwayat mutasi persediaan.'
                );
            }
        });
    }

    /**
     * Check if supplier can be safely deleted.
     */
    public function canBeDeleted(): bool
    {
        return !$this->stockMutations()->exists();
    }

    /**
     * Get the stock mutations for the supplier.
     */
    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    /**
     * Scope for active records.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

