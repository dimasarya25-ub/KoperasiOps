<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'invoice_id',
        'sale_id',
        'sale_item_id',
        'active_sale_item_id',
        'work_unit_id',
        'sale_number_snapshot',
        'transaction_date_snapshot',
        'work_unit_name_snapshot',
        'item_type',
        'item_name_snapshot',
        'item_code_snapshot',
        'unit_name_snapshot',
        'quantity',
        'selling_price',
        'cooperative_price',
        'fee_amount',
        'subtotal_selling_price',
        'subtotal_cooperative_price',
        'subtotal_fee',
        'notes',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'item_type'    => 'goods',
        'fee_amount'   => '0.00',
        'subtotal_fee' => '0.00',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'transaction_date_snapshot'  => 'date',
        'quantity'                   => 'integer',
        'selling_price'              => 'decimal:2',
        'cooperative_price'          => 'decimal:2',
        'fee_amount'                 => 'decimal:2',
        'subtotal_selling_price'     => 'decimal:2',
        'subtotal_cooperative_price' => 'decimal:2',
        'subtotal_fee'               => 'decimal:2',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::deleting(function (InvoiceItem $item) {
            // Perlindungan integritas: rincian invoice non-draft dilarang dihapus
            if ($item->invoice && $item->invoice->status !== 'draft') {
                throw new DomainException(
                    "Item rincian pada invoice yang sudah diterbitkan atau dibatalkan tidak dapat dihapus."
                );
            }
        });
    }

    /**
     * Get the parent invoice.
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    /**
     * Get the source sale (Bon).
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    /**
     * Get the source sale item.
     */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class, 'sale_item_id');
    }

    /**
     * Get the work unit associated with this billed item.
     */
    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class, 'work_unit_id');
    }
}

