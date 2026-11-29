import { Link } from '@inertiajs/react';
import { Icon } from '@/components/site/Icons';
import { CATEGORY_STYLES, categoryStyle } from '@/lib/aqi';
import { formatDateTime, formatNumber } from '@/lib/format';
import { useFollowed } from '@/lib/follow';
import { describeWeather } from '@/lib/weather';

export const CATEGORY_TINT = {
    good: 'from-emerald-50 via-emerald-100/60 to-teal-100',
    moderate: 'from-amber-50 via-yellow-100/60 to-amber-100',
    unhealthy_sensitive: 'from-orange-50 via-orange-100/60 to-amber-100',
    unhealthy: 'from-rose-50 via-red-100/60 to-rose-100',
    very_unhealthy: 'from-fuchsia-50 via-purple-100/60 to-purple-200',
    hazardous: 'from-rose-100 via-rose-200/60 to-red-200',
};

const SCALE = [
    { key: 'good', label: 'Good', from: 0, to: 50 },
    { key: 'moderate', label: 'Moderate', from: 50, to: 100 },
    { key: 'unhealthy_sensitive', label: 'Sensitive', from: 100, to: 150 },
    { key: 'unhealthy', label: 'Unhealthy', from: 150, to: 200 },
    { key: 'very_unhealthy', label: 'V. Unhealthy', from: 200, to: 300 },
    { key: 'hazardous', label: 'Hazardous', from: 300, to: 500 },
];

/** Position (0–100%) on an equal-width segmented scale. */
function scalePosition(aqi) {
    const v = Math.min(Math.max(aqi, 0), 500);
    const i = SCALE.findIndex((s) => v <= s.to);
    const seg = SCALE[i === -1 ? SCALE.length - 1 : i];
    const idx = SCALE.indexOf(seg);
    return ((idx + (v - seg.from) / (seg.to - seg.from)) / SCALE.length) * 100;
}

export function ScaleBar({ aqi }) {
    return (
        <div className="w-full">
            <div className="grid grid-cols-6 text-[11px] font-semibold text-site-ink/80">
                {SCALE.map((s) => (
                    <span key={s.key} className="truncate px-0.5 text-center">
                        {s.label}
                    </span>
                ))}
            </div>
            <div className="relative mt-1.5">
                <div className="grid h-2 grid-cols-6 gap-0.5 overflow-hidden rounded-full">
                    {SCALE.map((s) => (
                        <span key={s.key} style={{ backgroundColor: CATEGORY_STYLES[s.key].bar }} />
                    ))}
                </div>
                {aqi != null && (
                    <span
                        className="absolute top-1/2 size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-[3px] border-white shadow-md"
                        style={{ left: `${scalePosition(aqi)}%`, backgroundColor: categoryStyle(SCALE.find((s) => aqi <= s.to)?.key ?? 'hazardous').bar }}
                        aria-label={`Current AQI ${aqi}`}
                    />
                )}
            </div>
            <div className="mt-1 grid grid-cols-6 text-[11px] text-site-muted">
                {SCALE.map((s, i) => (
                    <span key={s.key} className="flex justify-between">
                        <span>{i === 0 ? 0 : ''}</span>
                        <span className="-mr-2">{i === SCALE.length - 1 ? '301+' : s.to}</span>
                    </span>
                ))}
            </div>
        </div>
    );
}

/** Semicircular dial (original): six coloured arcs and a needle. */
export function AqiDial({ aqi, size = 180 }) {
    const r = 70;
    const cx = 90;
    const cy = 86;
    const pos = aqi == null ? 0 : scalePosition(aqi) / 100;
    const angle = Math.PI * (1 - pos);
    const arc = (a0, a1) => {
        const p = (a) => [cx + r * Math.cos(a), cy - r * Math.sin(a)];
        const [x0, y0] = p(a0);
        const [x1, y1] = p(a1);
        return `M${x0},${y0} A${r},${r} 0 0 1 ${x1},${y1}`;
    };

    return (
        <svg viewBox="0 0 180 104" width={size} className="max-w-full" role="img" aria-label={`AQI dial at ${aqi ?? 'no data'}`}>
            {SCALE.map((s, i) => {
                const a0 = Math.PI * (1 - i / SCALE.length) - 0.02;
                const a1 = Math.PI * (1 - (i + 1) / SCALE.length) + 0.02;
                return <path key={s.key} d={arc(a0, a1)} stroke={CATEGORY_STYLES[s.key].bar} strokeWidth="14" fill="none" />;
            })}
            {aqi != null && (
                <g style={{ transition: 'transform .6s' }}>
                    <line x1={cx} y1={cy} x2={cx + (r - 18) * Math.cos(angle)} y2={cy - (r - 18) * Math.sin(angle)} stroke="#1d2433" strokeWidth="3.5" strokeLinecap="round" />
                    <circle cx={cx} cy={cy} r="7" fill="#1d2433" />
                    <circle cx={cx} cy={cy} r="3" fill="#fff" />
                </g>
            )}
        </svg>
    );
}

export function WeatherPanel({ weather, loading }) {
    if (loading || !weather) {
        return (
            <div className="rounded-2xl bg-white/70 p-5 ring-1 ring-white backdrop-blur">
                <div className="h-6 w-28 animate-pulse rounded bg-slate-200/80" />
                <div className="mt-4 grid grid-cols-3 gap-3">
                    {[0, 1, 2].map((i) => (
                        <div key={i} className="h-10 animate-pulse rounded bg-slate-200/70" />
                    ))}
                </div>
                {!loading && <p className="mt-3 text-xs text-site-muted">Weather unavailable right now.</p>}
            </div>
        );
    }

    const { label, icon } = describeWeather(weather.weather_code);

    return (
        <div className="overflow-hidden rounded-2xl bg-white/75 ring-1 ring-white backdrop-blur">
            <div className="flex items-center gap-4 px-5 py-4">
                <Icon name={weather.is_day || icon !== 'clear' ? icon : 'clear'} className="size-12" />
                <p className="font-display text-4xl font-bold text-site-ink">
                    {formatNumber(weather.temperature, 0)}
                    <span className="align-top text-lg font-semibold">°C</span>
                </p>
                <div className="text-sm">
                    <p className="font-semibold text-site-ink">{label}</p>
                    <p className="text-site-muted">Feels {formatNumber(weather.apparent_temperature, 0)}°</p>
                </div>
            </div>
            <dl className="grid grid-cols-3 divide-x divide-site-line border-t border-site-line text-center text-sm">
                {[
                    ['humidity', 'Humidity', `${weather.humidity ?? '—'} %`],
                    ['wind', 'Wind', `${formatNumber(weather.wind_speed)} km/h`],
                    ['uv', 'UV index', formatNumber(weather.uv_index)],
                ].map(([icon, name, value]) => (
                    <div key={name} className="px-2 py-3">
                        <dt className="flex items-center justify-center gap-1 text-xs text-site-muted">
                            <Icon name={icon} className="size-4" />
                            {name}
                        </dt>
                        <dd className="mt-0.5 font-semibold text-site-ink">{value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

/**
 * The main "Live AQI" card for a station.
 */
export default function AqiHeroCard({ station, weather, weatherLoading, reportHref }) {
    const { isFollowed, toggle } = useFollowed();

    if (!station) {
        return <div className="site-card p-10 text-center text-site-muted">No stations are being monitored yet.</div>;
    }

    const reading = station.latest_reading;
    const key = reading?.category?.key;
    const style = categoryStyle(key);
    const followed = isFollowed(station.id);

    return (
        <article className="site-card overflow-hidden">
            <header className="flex flex-wrap items-start justify-between gap-4 px-6 pt-6 pb-5 sm:px-8">
                <div>
                    <h1 className="font-display text-xl font-bold text-site-ink sm:text-2xl">Real-time Air Quality Index (AQI)</h1>
                    <Link href={reportHref} className="mt-1 inline-block font-display text-lg font-semibold text-brand underline decoration-brand/30 underline-offset-4 hover:decoration-brand">
                        {[station.name, station.region, station.country].filter(Boolean).join(', ')}
                    </Link>
                    <p className="mt-1 text-sm text-site-muted italic">
                        Last updated: {formatDateTime(reading?.measured_at, station.timezone)} (local time)
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <Link
                        href={reportHref}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-brand/40 px-4 py-2 text-sm font-semibold text-brand hover:bg-brand-soft"
                    >
                        Full report <Icon name="arrow" className="size-4" />
                    </Link>
                    <button
                        type="button"
                        onClick={() => toggle(station.id)}
                        aria-pressed={followed}
                        aria-label={followed ? 'Unfollow station' : 'Follow station'}
                        className={`flex size-10 items-center justify-center rounded-full border ${followed ? 'border-rose-200 bg-rose-50 text-rose-500' : 'border-site-line text-brand hover:bg-brand-soft'}`}
                    >
                        <Icon name={followed ? 'heartFilled' : 'heart'} className="size-5" />
                    </button>
                </div>
            </header>

            <div className={`grid gap-8 bg-gradient-to-br px-6 py-7 sm:px-8 lg:grid-cols-[minmax(0,1.25fr)_auto_minmax(0,1fr)] lg:items-center ${CATEGORY_TINT[key] ?? 'from-slate-50 to-slate-100'}`}>
                {/* Reading */}
                <div>
                    <div className="flex flex-wrap items-end gap-x-8 gap-y-4">
                        <div>
                            <p className="flex items-center gap-2 text-sm font-semibold text-site-ink">
                                <span className="relative flex size-2.5">
                                    <span className="absolute inline-flex size-full animate-ping rounded-full opacity-60" style={{ backgroundColor: style.bar }} />
                                    <span className="relative inline-flex size-2.5 rounded-full" style={{ backgroundColor: style.bar }} />
                                </span>
                                Live AQI
                            </p>
                            <p className="font-display text-[84px] leading-none font-extrabold tracking-tight tabular-nums" style={{ color: style.text }}>
                                {reading?.us_aqi ?? '—'}
                                <span className="ml-1 align-baseline text-xs font-medium tracking-normal text-site-muted">AQI (US)</span>
                            </p>
                        </div>
                        <div className="pb-2">
                            <p className="text-sm font-medium text-site-muted">Air quality is</p>
                            <p className="mt-1 rounded-xl bg-white/60 px-4 py-2 font-display text-xl font-bold ring-1 ring-white" style={{ color: style.text }}>
                                {reading?.category?.label ?? 'Unknown'}
                            </p>
                        </div>
                    </div>

                    <div className="mt-5 flex gap-8 text-sm">
                        <p>
                            <span className="font-semibold text-site-muted">PM2.5: </span>
                            <span className="font-display text-lg font-bold text-site-ink">{formatNumber(reading?.pollutants?.pm2_5, 0)}</span>{' '}
                            <span className="text-xs text-site-muted">µg/m³</span>
                        </p>
                        <p>
                            <span className="font-semibold text-site-muted">PM10: </span>
                            <span className="font-display text-lg font-bold text-site-ink">{formatNumber(reading?.pollutants?.pm10, 0)}</span>{' '}
                            <span className="text-xs text-site-muted">µg/m³</span>
                        </p>
                    </div>

                    <div className="mt-5 max-w-md">
                        <ScaleBar aqi={reading?.us_aqi} />
                    </div>
                </div>

                {/* Dial */}
                <div className="hidden justify-center lg:flex">
                    <AqiDial aqi={reading?.us_aqi} />
                </div>

                {/* Weather */}
                <WeatherPanel weather={weather} loading={weatherLoading} />
            </div>
        </article>
    );
}
