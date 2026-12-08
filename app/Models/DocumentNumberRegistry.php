<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentNumberRegistry extends Model
{
    use HasFactory;

    protected $table = 'document_number_registries';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'document_year',
        'sequence_number',
        'formatted_number',
        'document_type',
        'invoice_id',
        'reference_label',
        'source_type',
        'issued_by',
        'issued_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'document_year'   => 'integer',
        'sequence_number' => 'integer',
        'invoice_id'      => 'integer',
        'issued_by'       => 'integer',
        'issued_at'       => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $registry): void {
            if ($registry->isDirty(['document_year', 'sequence_number', 'formatted_number', 'document_type'])) {
                throw new DomainException(
                    "Nomor dokumen terdaftar [{$registry->getOriginal('formatted_number')}] tahun {$registry->getOriginal('document_year')} bersifat permanen dan tidak boleh diubah."
                );
            }
        });

        static::deleting(function (self $registry): void {
            throw new DomainException(
                "Entri registrasi nomor dokumen [{$registry->formatted_number}] tahun {$registry->document_year} tidak boleh dihapus atau dilepaskan."
            );
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function getSequenceCodeAttribute(): string
    {
        return str_pad((string) $this->sequence_number, 3, '0', STR_PAD_LEFT);
    }
}

