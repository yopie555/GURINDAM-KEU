export function formatIdr(value) {
    if (value === null || value === undefined || value === '') return 'Rp 0,00';
    const num = Number(value);
    if (Number.isNaN(num)) return String(value);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
}

export function formatCompactIdr(value) {
    const num = Number(value || 0);
    if (Math.abs(num) >= 1e12) {
        return `Rp ${(num / 1e12).toFixed(2).replace('.', ',')} T`;
    }
    if (Math.abs(num) >= 1e9) {
        return `Rp ${(num / 1e9).toFixed(2).replace('.', ',')} M`;
    }
    if (Math.abs(num) >= 1e6) {
        return `Rp ${(num / 1e6).toFixed(1).replace('.', ',')} Jt`;
    }
    return formatIdr(num);
}

export function formatPct(value) {
    const num = Number(value || 0);
    return `${num.toFixed(2).replace('.', ',')}%`;
}

export function formatDateTime(iso) {
    if (!iso) return '-';
    try {
        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone: 'Asia/Jakarta',
        }).format(new Date(iso)) + ' WIB';
    } catch {
        return iso;
    }
}
