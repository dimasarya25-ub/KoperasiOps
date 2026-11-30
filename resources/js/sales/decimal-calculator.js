/**
 * Kalkulator pratinjau finansial Sales/Bon berbasis BigInt minor units (sen).
 *
 * Seluruh operasi nominal TIDAK menggunakan tipe Number / floating-point
 * guna mencegah galat pembulatan IEEE-754 hingga batas DECIMAL(15,2).
 */

export const MAX_DECIMAL_MINOR = 999999999999999n;
export const MAX_UINT32_QUANTITY = 4294967295n;

export function supportsBigInt() {
    return typeof BigInt === 'function';
}

/**
 * Mengonversi string angka desimal maksimal 2 digit di belakang koma menjadi BigInt minor units.
 * Contoh: "50000" -> 5000000n, "50000.5" -> 5000050n, "50000.25" -> 5000025n.
 *
 * @param {string|null|undefined} raw
 * @returns {{ ok: boolean, minor?: bigint, error?: string, empty?: boolean }}
 */
export function parseDecimalToMinorUnits(raw) {
    if (!supportsBigInt()) {
        return {
            ok: false,
            error: 'Browser tidak mendukung BigInt untuk pratinjau nominal presisi tinggi.',
        };
    }

    const str = typeof raw === 'string' ? raw.trim() : String(raw ?? '').trim();
    if (str === '') {
        return { ok: false, empty: true, error: 'Nominal wajib diisi.' };
    }

    if (str.startsWith('-')) {
        return { ok: false, error: 'Nominal tidak boleh bernilai negatif.' };
    }

    const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(str);
    if (!match) {
        return {
            ok: false,
            error: 'Format nominal harus angka desimal dengan titik (contoh: 50000 atau 50000.50).',
        };
    }

    const intPart = match[1].replace(/^0+(?=\d)/, '');
    const decPart = (match[2] ?? '').padEnd(2, '0');
    const minor = BigInt(intPart + decPart);

    if (minor > MAX_DECIMAL_MINOR) {
        return {
            ok: false,
            overflow: true,
            error: 'Nominal melebihi batas maksimum kapasitas Rp 9.999.999.999.999,99.',
        };
    }

    return { ok: true, minor };
}

/**
 * Mem-parsing quantity bilangan bulat positif >= 1 hingga batas UNSIGNED INT MySQL.
 *
 * @param {string|number|null|undefined} raw
 * @returns {{ ok: boolean, quantity?: bigint, error?: string, empty?: boolean }}
 */
export function parsePositiveQuantity(raw) {
    if (!supportsBigInt()) {
        return {
            ok: false,
            error: 'Browser tidak mendukung BigInt untuk kalkulasi kuantitas.',
        };
    }

    const str = typeof raw === 'string' ? raw.trim() : String(raw ?? '').trim();
    if (str === '') {
        return { ok: false, empty: true, error: 'Kuantitas wajib diisi.' };
    }

    if (!/^\d+$/.test(str)) {
        return { ok: false, error: 'Kuantitas harus berupa bilangan bulat positif.' };
    }

    const quantity = BigInt(str);
    if (quantity < 1n || quantity > MAX_UINT32_QUANTITY) {
        return {
            ok: false,
            error: 'Kuantitas harus berada di antara 1 sampai 4.294.967.295.',
        };
    }

    return { ok: true, quantity };
}

/**
 * Memformat BigInt minor units menjadi string mata uang Rupiah (Rp X.XXX,XX).
 *
 * @param {bigint} minor
 * @returns {string}
 */
export function formatMinorToRupiah(minor) {
    const negative = minor < 0n;
    const abs = negative ? -minor : minor;
    const digits = abs.toString().padStart(3, '0');
    const intPart = digits.slice(0, -2);
    const decPart = digits.slice(-2);
    const grouped = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${negative ? '-Rp ' : 'Rp '}${grouped},${decPart}`;
}

/**
 * Menghitung pratinjau satu baris item sesuai kontrak SaleFinancialCalculator M4.2.1.
 *
 * @param {{ quantity: string, selling_price: string, cooperative_price: string }} item
 * @returns {{
 *   ok: boolean,
 *   empty?: boolean,
 *   error?: string,
 *   feeUnitMinor?: bigint,
 *   subtotalSellingMinor?: bigint,
 *   subtotalCooperativeMinor?: bigint,
 *   subtotalFeeMinor?: bigint,
 *   formatted?: {
 *     feeUnit: string,
 *     subtotalSelling: string,
 *     subtotalCooperative: string,
 *     subtotalFee: string,
 *   }
 * }}
 */
export function calculateItemPreview(item) {
    if (!supportsBigInt()) {
        return {
            ok: false,
            error: 'Browser tidak mendukung BigInt. Pratinjau otomatis dinonaktifkan; perhitungan akhir diproses akurat oleh server.',
        };
    }

    const qtyRes = parsePositiveQuantity(item?.quantity);
    const sellRes = parseDecimalToMinorUnits(item?.selling_price);
    const coopRes = parseDecimalToMinorUnits(item?.cooperative_price);

    if (qtyRes.empty && sellRes.empty && coopRes.empty) {
        return { ok: false, empty: true };
    }

    if (!qtyRes.ok) {
        return { ok: false, error: qtyRes.error };
    }

    if (!sellRes.ok) {
        return { ok: false, error: sellRes.empty ? 'Harga penagihan BNI wajib diisi.' : sellRes.error };
    }

    if (sellRes.minor <= 0n) {
        return { ok: false, error: 'Harga penagihan BNI harus lebih besar dari Rp 0,00.' };
    }

    if (!coopRes.ok) {
        return { ok: false, error: coopRes.empty ? 'Harga koperasi wajib diisi (boleh 0).' : coopRes.error };
    }

    const feeUnitMinor = sellRes.minor - coopRes.minor;
    if (feeUnitMinor < 0n) {
        return {
            ok: false,
            negativeFee: true,
            error: 'Harga penagihan BNI tidak boleh lebih rendah dari harga koperasi (fee negatif ditolak).',
        };
    }

    const subtotalSellingMinor = qtyRes.quantity * sellRes.minor;
    const subtotalCooperativeMinor = qtyRes.quantity * coopRes.minor;
    const subtotalFeeMinor = qtyRes.quantity * feeUnitMinor;

    if (
        subtotalSellingMinor > MAX_DECIMAL_MINOR
        || subtotalCooperativeMinor > MAX_DECIMAL_MINOR
        || subtotalFeeMinor > MAX_DECIMAL_MINOR
    ) {
        return {
            ok: false,
            overflow: true,
            error: 'Subtotal item melebihi batas kapasitas Rp 9.999.999.999.999,99.',
        };
    }

    return {
        ok: true,
        feeUnitMinor,
        subtotalSellingMinor,
        subtotalCooperativeMinor,
        subtotalFeeMinor,
        formatted: {
            feeUnit: formatMinorToRupiah(feeUnitMinor),
            subtotalSelling: formatMinorToRupiah(subtotalSellingMinor),
            subtotalCooperative: formatMinorToRupiah(subtotalCooperativeMinor),
            subtotalFee: formatMinorToRupiah(subtotalFeeMinor),
        },
    };
}

/**
 * Mengakumulasi pratinjau total beberapa item transaksi Bon tanpa floating-point.
 *
 * @param {Array<{ quantity: string, selling_price: string, cooperative_price: string }>} items
 */
export function calculateOrderPreview(items) {
    if (!supportsBigInt()) {
        return {
            ok: false,
            error: 'Browser tidak mendukung BigInt. Pratinjau total dinonaktifkan tanpa fallback float.',
            itemResults: [],
        };
    }

    let totalSellingMinor = 0n;
    let totalCooperativeMinor = 0n;
    let totalFeeMinor = 0n;
    let hasError = false;
    let firstError = null;
    const itemResults = [];

    for (const item of items) {
        const res = calculateItemPreview(item);
        itemResults.push(res);

        if (!res.ok) {
            if (!res.empty) {
                hasError = true;
                firstError ??= res.error;
            }
            continue;
        }

        totalSellingMinor += res.subtotalSellingMinor;
        totalCooperativeMinor += res.subtotalCooperativeMinor;
        totalFeeMinor += res.subtotalFeeMinor;

        if (
            totalSellingMinor > MAX_DECIMAL_MINOR
            || totalCooperativeMinor > MAX_DECIMAL_MINOR
            || totalFeeMinor > MAX_DECIMAL_MINOR
        ) {
            hasError = true;
            firstError = 'Akumulasi total transaksi melebihi batas maksimum Rp 9.999.999.999.999,99.';
        }
    }

    return {
        ok: !hasError,
        error: firstError,
        itemResults,
        totals: {
            sellingMinor: totalSellingMinor,
            cooperativeMinor: totalCooperativeMinor,
            feeMinor: totalFeeMinor,
            formatted: {
                totalSelling: hasError ? '—' : formatMinorToRupiah(totalSellingMinor),
                totalCooperative: hasError ? '—' : formatMinorToRupiah(totalCooperativeMinor),
                totalFee: hasError ? '—' : formatMinorToRupiah(totalFeeMinor),
            },
        },
    };
}
