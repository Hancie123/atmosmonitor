export function formatDateTime(iso, timeZone, options = {}) {
    if (!iso) return '—';

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
        ...options,
    }).format(new Date(normalizeIso(iso)));
}

export function formatHour(iso, timeZone) {
    return new Intl.DateTimeFormat(undefined, {
        hour: '2-digit',
        minute: '2-digit',
        timeZone,
    }).format(new Date(normalizeIso(iso)));
}

export function formatRelative(iso) {
    if (!iso) return 'never';

    const seconds = Math.round((new Date(normalizeIso(iso)).getTime() - Date.now()) / 1000);
    const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });
    const units = [
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return rtf.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

export function formatNumber(value, digits = 1) {
    if (value === null || value === undefined) return '—';

    return Number(value).toLocaleString(undefined, { maximumFractionDigits: digits });
}

/** Forecast timestamps arrive as "YYYY-MM-DD HH:MM:SS" in UTC. */
function normalizeIso(value) {
    return /[zZ]|[+-]\d{2}:?\d{2}$/.test(value) ? value : `${value.replace(' ', 'T')}Z`;
}
