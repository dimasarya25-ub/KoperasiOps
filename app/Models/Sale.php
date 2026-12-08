<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sale_number',
        'physical_bon_number',
        'transaction_type',
        'branch_id',
        'work_unit_id',
        'pic_name',
        'customer_name',
        'transaction_date',
        'transaction_at',
        'status',
        'billing_status',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'notes',
        'created_by',
        'posted_by',
        'posted_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'transaction_type'     => 'bon',
        'status'               => 'draft',
        'total_selling_amount' => '0.00',
        'total_fee_amount'     => '0.00',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'transaction_date'         => 'date',
        'transaction_at'           => 'datetime',
        'posted_at'                => 'datetime',
        'cancelled_at'             => 'datetime',
        'total_selling_amount'     => 'decimal:2',
        'total_cooperative_amount' => 'decimal:2',
        'total_fee_amount'         => 'decimal:2',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (Sale $sale) {
            // Perlindungan integritas: transaksi posted dan cancelled dilarang dihapus
            if ($sale->status !== 'draft') {
                throw new DomainException(
                    "Transaksi [{$sale->sale_number}] dengan status '{$sale->status}' tidak dapat dihapus."
                );
            }
        });
    }

    /**
     * Get the branch for the sale.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the work unit for the sale.
     */
    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class);
    }

    /**
     * Get the user who created the sale.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who posted the sale.
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Get the user who cancelled the sale.
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the line items for the sale.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    /**
     * Get the invoice items referencing this sale.
     */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'sale_id');
    }

    /**
     * Scope for Bon transactions.
     */
    public function scopeBon($query)
    {
        return $query->where('transaction_type', 'bon');
    }

    /**
     * Scope for Direct sales.
     */
    public function scopeDirect($query)
    {
        return $query->where('transaction_type', 'direct');
    }

    /**
     * Scope for draft status.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for posted status.
     */
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    /**
     * Scope for cancelled status.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Scope for posted and unbilled sales (Phase 5 invoice candidate guard).
     */
    public function scopeUnbilled($query)
    {
        return $query->where('status', 'posted')
            ->where('billing_status', 'unbilled');
    }
}

