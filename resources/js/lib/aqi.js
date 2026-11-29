/**
 * Presentation metadata for US AQI categories (keys match App\Enums\AqiCategory).
 */
export const CATEGORY_STYLES = {
    good: { badge: 'bg-emerald-100 text-emerald-800 ring-emerald-600/20', bar: '#10b981', accent: 'border-emerald-500', text: '#047857' },
    moderate: { badge: 'bg-yellow-100 text-yellow-800 ring-yellow-600/20', bar: '#eab308', accent: 'border-yellow-500', text: '#a16207' },
    unhealthy_sensitive: { badge: 'bg-orange-100 text-orange-800 ring-orange-600/20', bar: '#f97316', accent: 'border-orange-500', text: '#c2410c' },
    unhealthy: { badge: 'bg-red-100 text-red-800 ring-red-600/20', bar: '#ef4444', accent: 'border-red-500', text: '#b91c1c' },
    very_unhealthy: { badge: 'bg-purple-100 text-purple-800 ring-purple-600/20', bar: '#a855f7', accent: 'border-purple-500', text: '#7e22ce' },
    hazardous: { badge: 'bg-rose-200 text-rose-950 ring-rose-900/30', bar: '#881337', accent: 'border-rose-900', text: '#881337' },
};

const UNKNOWN = { badge: 'bg-slate-100 text-slate-600 ring-slate-500/20', bar: '#94a3b8', accent: 'border-slate-300', text: '#4a4f55' };

export function categoryStyle(key) {
    return CATEGORY_STYLES[key] ?? UNKNOWN;
}

/** Mirrors App\Enums\AqiCategory::fromUsAqi for client-side data (forecast). */
export function categoryKeyFromAqi(aqi) {
    if (aqi === null || aqi === undefined) return null;
    if (aqi <= 50) return 'good';
    if (aqi <= 100) return 'moderate';
    if (aqi <= 150) return 'unhealthy_sensitive';
    if (aqi <= 200) return 'unhealthy';
    if (aqi <= 300) return 'very_unhealthy';
    return 'hazardous';
}

export const POLLUTANTS = [
    { key: 'pm2_5', label: 'PM2.5', name: 'Fine particulate matter', unit: 'µg/m³' },
    { key: 'pm10', label: 'PM10', name: 'Coarse particulate matter', unit: 'µg/m³' },
    { key: 'ozone', label: 'O₃', name: 'Ozone', unit: 'µg/m³' },
    { key: 'nitrogen_dioxide', label: 'NO₂', name: 'Nitrogen dioxide', unit: 'µg/m³' },
    { key: 'sulphur_dioxide', label: 'SO₂', name: 'Sulphur dioxide', unit: 'µg/m³' },
    { key: 'carbon_monoxide', label: 'CO', name: 'Carbon monoxide', unit: 'µg/m³' },
];
