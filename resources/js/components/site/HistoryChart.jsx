import { useMemo, useState } from 'react';
import { Icon } from '@/components/site/Icons';
import { categoryStyle } from '@/lib/aqi';
import { formatNumber } from '@/lib/format';
import { BREAKPOINTS, pollutantCategory } from '@/lib/pollutants';

const RANGES = [
    { hours: 24, label: '24 Hours' },
    { hours: 48, label: '48 Hours' },
    { hours: 168, label: '7 Days' },
];

const METRICS = ['aqi', 'pm2_5', 'pm10', 'ozone', 'nitrogen_dioxide', 'sulphur_dioxide', 'carbon_monoxide'];

const W = 1000;
const H = 320;
const PAD = { top: 16, right: 12, bottom: 44, left: 52 };

function valueOf(point, metric) {
    if (metric === 'aqi') return point.us_aqi ?? null;
    return point.pollutants?.[metric] ?? point[metric] ?? null;
}

function toDate(iso) {
    return new Date(/[zZ]|[+-]\d\d:?\d\d$/.test(iso) ? iso : `${iso.replace(' ', 'T')}Z`);
}

function niceMax(v) {
    if (v <= 0) return 10;
    const mag = 10 ** Math.floor(Math.log10(v));
    const step = [1, 2, 2.5, 5, 10].find((s) => s * mag * 5 >= v) * mag;
    return Math.ceil(v / step) * step;
}

/**
 * Historical (and optional forecast) chart with metric, range and chart-type controls.
 */
export default function HistoryChart({ points = [], forecast = null, stationName, timeZone }) {
    const [metric, setMetric] = useState('aqi');
    const [range, setRange] = useState(24);
    const [type, setType] = useState('bar');
    const [showForecast, setShowForecast] = useState(false);
    const [hover, setHover] = useState(null);

    const data = useMemo(() => {
        const since = Date.now() - range * 3600_000;
        const observed = points
            .map((p) => ({ t: toDate(p.measured_at), v: valueOf(p, metric), forecast: false }))
            .filter((p) => p.t.getTime() >= since && p.v !== null);
        const future = showForecast && forecast ? forecast.map((p) => ({ t: toDate(p.measured_at), v: valueOf(p, metric), forecast: true })).filter((p) => p.v !== null) : [];
        return [...observed, ...future];
    }, [points, forecast, metric, range, showForecast]);

    const observed = data.filter((d) => !d.forecast);
    const min = observed.reduce((m, d) => (m === null || d.v < m.v ? d : m), null);
    const max = observed.reduce((m, d) => (m === null || d.v > m.v ? d : m), null);

    const fmtTime = (d) => d.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit', timeZone });
    const fmtDate = (d) => d.toLocaleDateString(undefined, { day: '2-digit', month: '2-digit', year: 'numeric', timeZone });
    const unit = metric === 'aqi' ? 'AQI (US)' : 'µg/m³';
    const colourFor = (v) => categoryStyle(pollutantCategory(metric, v)).bar;

    const innerW = W - PAD.left - PAD.right;
    const innerH = H - PAD.top - PAD.bottom;
    const yMax = niceMax(Math.max(...data.map((d) => d.v), metric === 'aqi' ? 100 : 1));
    const yTicks = [0, 0.2, 0.4, 0.6, 0.8, 1].map((f) => f * yMax);
    const slot = data.length ? innerW / data.length : innerW;
    const xc = (i) => PAD.left + slot * i + slot / 2;
    const y = (v) => PAD.top + innerH - (v / yMax) * innerH;
    const labelEvery = Math.max(1, Math.ceil(data.length / 10));

    const onMove = (e) => {
        const rect = e.currentTarget.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * W;
        const i = Math.floor((x - PAD.left) / slot);
        setHover(i >= 0 && i < data.length ? i : null);
    };

    return (
        <section>
            <div className="flex flex-wrap items-end justify-between gap-4 border-b border-site-line pb-4">
                <div>
                    <p className="text-sm text-site-muted">AQI Graph</p>
                    <h2 className="site-section-title">Historical Air Quality Data</h2>
                    <p className="font-display text-lg font-semibold text-brand">{stationName}</p>
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    <div className="flex gap-1 rounded-xl border border-site-line bg-white p-1">
                        {['line', 'bar'].map((t) => (
                            <button
                                key={t}
                                type="button"
                                onClick={() => setType(t)}
                                aria-pressed={type === t}
                                aria-label={`${t} chart`}
                                className={`rounded-lg p-1.5 ${type === t ? 'bg-site-ink text-white' : 'text-site-muted hover:bg-site-bg'}`}
                            >
                                <Icon name={t === 'line' ? 'lineChart' : 'barChart'} className="size-5" />
                            </button>
                        ))}
                    </div>
                    <select value={range} onChange={(e) => setRange(Number(e.target.value))} className="site-select" aria-label="Time range">
                        {RANGES.map((r) => (
                            <option key={r.hours} value={r.hours}>
                                {r.label}
                            </option>
                        ))}
                    </select>
                    <select value={metric} onChange={(e) => setMetric(e.target.value)} className="site-select" aria-label="Metric">
                        {METRICS.map((m) => (
                            <option key={m} value={m}>
                                {BREAKPOINTS[m].label}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <div className="site-card mt-6 p-5 sm:p-7">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex flex-wrap items-center gap-3">
                        <span className="inline-flex items-center gap-2 rounded-xl border border-site-line px-4 py-2 text-sm font-semibold text-site-ink">
                            <span className="size-3 rounded-full bg-site-muted" />
                            {stationName}
                        </span>
                        {forecast && (
                            <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-site-muted">
                                <input type="checkbox" checked={showForecast} onChange={(e) => setShowForecast(e.target.checked)} className="size-4 rounded border-site-line text-brand" />
                                Include 48 h forecast
                            </label>
                        )}
                    </div>
                    <div className="flex gap-3">
                        {[
                            [min, 'Min.', 'text-emerald-700 bg-emerald-50', '↓'],
                            [max, 'Max.', 'text-rose-700 bg-rose-50', '↑'],
                        ].map(([pt, label, chip, arrow]) =>
                            pt ? (
                                <div key={label} className="flex items-center gap-3 rounded-xl border border-site-line py-1.5 pr-3 pl-1.5">
                                    <span className="rounded-lg px-3 py-2 font-display text-lg font-bold text-white" style={{ backgroundColor: colourFor(pt.v) }}>
                                        {formatNumber(pt.v, metric === 'aqi' ? 0 : 1)}
                                    </span>
                                    <span className="text-xs">
                                        <span className={`rounded px-1.5 py-0.5 font-semibold ${chip}`}>
                                            {arrow} {label} {BREAKPOINTS[metric].label}
                                        </span>
                                        <span className="mt-1 flex items-center gap-1 text-site-muted">
                                            <Icon name="clock" className="size-3.5" /> {fmtTime(pt.t)}
                                        </span>
                                    </span>
                                </div>
                            ) : null,
                        )}
                    </div>
                </div>

                {data.length === 0 ? (
                    <p className="py-20 text-center text-sm text-site-muted">No data for this range yet.</p>
                ) : (
                    <div className="relative mt-6">
                        <svg viewBox={`0 0 ${W} ${H}`} className="h-auto w-full" onMouseMove={onMove} onMouseLeave={() => setHover(null)} role="img" aria-label={`${BREAKPOINTS[metric].label} history`}>
                            {yTicks.map((t) => (
                                <g key={t}>
                                    <line x1={PAD.left} x2={W - PAD.right} y1={y(t)} y2={y(t)} stroke="#e4e8f0" />
                                    <text x={PAD.left - 10} y={y(t) + 4} textAnchor="end" fontSize="12" fill="#5b6475">
                                        {formatNumber(t, 0)}
                                    </text>
                                </g>
                            ))}
                            <text transform={`translate(14 ${PAD.top + innerH / 2}) rotate(-90)`} textAnchor="middle" fontSize="12" fontWeight="600" fill="#1d2433">
                                {unit}
                            </text>

                            {type === 'bar' ? (
                                data.map((d, i) => (
                                    <rect
                                        key={i}
                                        x={xc(i) - Math.max(slot * 0.32, 0.5)}
                                        y={y(d.v)}
                                        width={Math.max(slot * 0.64, 1)}
                                        height={PAD.top + innerH - y(d.v)}
                                        rx={Math.min(3, slot * 0.2)}
                                        fill={colourFor(d.v)}
                                        opacity={d.forecast ? 0.35 : hover === null || hover === i ? 0.92 : 0.55}
                                    />
                                ))
                            ) : (
                                <>
                                    <defs>
                                        <linearGradient id="area" x1="0" x2="0" y1="0" y2="1">
                                            <stop offset="0%" stopColor="#1f6feb" stopOpacity="0.18" />
                                            <stop offset="100%" stopColor="#1f6feb" stopOpacity="0" />
                                        </linearGradient>
                                    </defs>
                                    <path
                                        d={`M${xc(0)},${PAD.top + innerH} ${data.map((d, i) => `L${xc(i)},${y(d.v)}`).join(' ')} L${xc(data.length - 1)},${PAD.top + innerH}Z`}
                                        fill="url(#area)"
                                    />
                                    <path d={data.map((d, i) => `${i ? 'L' : 'M'}${xc(i)},${y(d.v)}`).join(' ')} fill="none" stroke="#1f6feb" strokeWidth="2.5" strokeLinejoin="round" />
                                    {data.map((d, i) => (
                                        <circle key={i} cx={xc(i)} cy={y(d.v)} r={hover === i ? 5 : 2.5} fill={colourFor(d.v)} stroke="#fff" strokeWidth="1.5" />
                                    ))}
                                </>
                            )}

                            {data.map((d, i) =>
                                i % labelEvery === 0 ? (
                                    <text key={i} x={xc(i)} y={PAD.top + innerH + 18} textAnchor="middle" fontSize="11" fill="#5b6475">
                                        {fmtTime(d.t)}
                                    </text>
                                ) : null,
                            )}
                            <text x={PAD.left} y={H - 4} fontSize="12" fontWeight="700" fill="#1d2433">
                                {fmtDate(data[0].t)}
                            </text>
                            <text x={W / 2} y={H - 4} textAnchor="middle" fontSize="12" fontWeight="700" fill="#1d2433">
                                Time
                            </text>
                            <text x={W - PAD.right} y={H - 4} textAnchor="end" fontSize="12" fontWeight="700" fill="#1d2433">
                                {fmtDate(data[data.length - 1].t)}
                            </text>
                            {hover !== null && <line x1={xc(hover)} x2={xc(hover)} y1={PAD.top} y2={PAD.top + innerH} stroke="#1d2433" strokeDasharray="3 3" opacity="0.4" />}
                        </svg>

                        {hover !== null && data[hover] && (
                            <div
                                className="pointer-events-none absolute top-2 z-10 -translate-x-1/2 rounded-xl bg-site-ink px-3 py-2 text-xs text-white shadow-lg"
                                style={{ left: `${(xc(hover) / W) * 100}%` }}
                            >
                                <p className="font-display text-base font-bold">
                                    {formatNumber(data[hover].v, metric === 'aqi' ? 0 : 1)} <span className="text-[11px] font-medium text-white/70">{unit}</span>
                                </p>
                                <p className="text-white/70">
                                    {data[hover].t.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short', timeZone })}
                                    {data[hover].forecast && ' · forecast'}
                                </p>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </section>
    );
}
