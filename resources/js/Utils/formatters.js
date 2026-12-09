export function formatRupiah(value) {
    const num = Number(value || 0);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(num);
}

export function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Number(value || 0));
}

export function calcPercent(collected, target) {
    if (!target || target <= 0) return 0;
    return Math.min(100, Math.round((Number(collected || 0) / Number(target)) * 100));
}
