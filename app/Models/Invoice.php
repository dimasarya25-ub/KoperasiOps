<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'invoice_number',
        'document_year',
        'branch_id',
        'branch_name_snapshot',
        'branch_code_snapshot',
        'invoice_date',
        'period_start',
        'period_end',
        'subject',
        'status',
        'payment_status',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'notes',
        'created_by',
        'issued_by',
        'issued_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status'                   => 'draft',
        'payment_status'           => null,
        'total_selling_amount'     => '0.00',
        'total_cooperative_amount' => null,
        'total_fee_amount'         => '0.00',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'document_year'            => 'integer',
        'invoice_date'             => 'date',
        'period_start'             => 'date',
        'period_end'               => 'date',
        'issued_at'                => 'datetime',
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
        static::saving(function (Invoice $invoice) {
            if ($invoice->exists && $invoice->getOriginal('status') !== 'draft') {
                if ($invoice->isDirty(['invoice_number', 'document_year'])) {
                    throw new DomainException(
                        "Nomor dokumen invoice [{$invoice->getOriginal('invoice_number')}] bersifat permanen setelah terbit dan tidak dapat diubah."
                    );
                }
            }

            if ($invoice->status === 'draft') {
                if ($invoice->invoice_number !== null || $invoice->document_year !== null) {
                    throw new DomainException(
                        'Invoice berstatus draft tidak boleh memiliki nomor dokumen maupun tahun dokumen sebelum diterbitkan.'
                    );
                }
            } elseif ($invoice->invoice_number !== null && $invoice->document_year === null && $invoice->invoice_date !== null) {
                $invoice->document_year = (int) $invoice->invoice_date->format('Y');
            }
        });

        static::deleting(function (Invoice $invoice) {
            // Perlindungan integritas historis: invoice issued dan cancelled dilarang dihapus
            if ($invoice->status !== 'draft') {
                throw new DomainException(
                    "Invoice [{$invoice->invoice_number}] dengan status '{$invoice->status}' tidak dapat dihapus."
                );
            }
        });
    }

    /**
     * Get the shared document number registry entries linked to this invoice.
     */
    public function numberRegistries(): HasMany
    {
        return $this->hasMany(DocumentNumberRegistry::class, 'invoice_id');
    }

    /**
     * Get the branch associated with this invoice.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * Get the user who created the invoice.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who issued the invoice.
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Get the user who cancelled the invoice.
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get the line items for the invoice.
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    /**
     * Scope for draft status.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for issued status.
     */
    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    /**
     * Scope for cancelled status.
     */
    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }
}

