<?php

namespace Tests\Unit;

use App\Services\Documents\IndonesianTerbilangFormatter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class IndonesianTerbilangFormatterTest extends TestCase
{
    private IndonesianTerbilangFormatter $formatter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->formatter = new IndonesianTerbilangFormatter;
    }

    public function test_converts_stakeholder_nota_amounts_accurately(): void
    {
        $this->assertSame('Nol Rupiah', $this->formatter->format('0.00'));
        $this->assertSame('Satu Rupiah', $this->formatter->format('1.00'));
        $this->assertSame('Sebelas Rupiah', $this->formatter->format('11.00'));
        $this->assertSame('Seribu Rupiah', $this->formatter->format('1000.00'));
        $this->assertSame(
            'Satu Juta Empat Ratus Dua Puluh Ribu Rupiah',
            $this->formatter->format('1420000.00')
        );
        $this->assertSame(
            'Enam Ratus Empat Puluh Tujuh Ribu Empat Ratus Tujuh Puluh Lima Rupiah',
            $this->formatter->format('647475.00')
        );
        $this->assertSame(
            'Tujuh Juta Lima Ratus Tiga Puluh Dua Ribu Tiga Ratus Tujuh Puluh Lima Rupiah',
            $this->formatter->format('7532375.00')
        );
        $this->assertSame(
            'Dua Juta Enam Puluh Dua Ribu Lima Ratus Rupiah',
            $this->formatter->format('2062500.00')
        );
    }

    public function test_handles_large_decimal15_2_values_and_cents_without_float_precision_loss(): void
    {
        $this->assertSame(
            'Sembilan Triliun Sembilan Ratus Sembilan Puluh Sembilan Miliar Sembilan Ratus Sembilan Puluh Sembilan Juta Sembilan Ratus Sembilan Puluh Sembilan Ribu Sembilan Ratus Sembilan Puluh Sembilan Rupiah Sembilan Puluh Sembilan Sen',
            $this->formatter->format('9999999999999.99')
        );

        $this->assertSame('Seratus Ribu Rupiah Lima Puluh Sen', $this->formatter->format('100000.50'));
    }

    public function test_formats_rupiah_strings_and_preserves_null_as_em_dash(): void
    {
        $this->assertSame('—', $this->formatter->formatRupiah(null));
        $this->assertSame('—', $this->formatter->formatRupiah(''));
        $this->assertSame('Rp 1.420.000,00', $this->formatter->formatRupiah('1420000.00'));
        $this->assertSame('1.420.000,00', $this->formatter->formatRupiah('1420000', withPrefix: false));
        $this->assertSame('Rp 9.999.999.999.999,99', $this->formatter->formatRupiah('9999999999999.99'));
    }

    public function test_rejects_invalid_numeric_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->formatter->format('abc');
    }
}
