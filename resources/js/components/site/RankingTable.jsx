import { Link } from '@inertiajs/react';
import { Icon } from '@/components/site/Icons';
import { categoryStyle } from '@/lib/aqi';
import { useFollowed } from '@/lib/follow';
import { WHO_PM25_24H } from '@/lib/pollutants';

/** Small arc gauge with the AQI value inside. */
function ArcGauge({ aqi }) {
    const style = categoryStyle(aqi == null ? null : aqi <= 50 ? 'good' : aqi <= 100 ? 'moderate' : aqi <= 150 ? 'unhealthy_sensitive' : aqi <= 200 ? 'unhealthy' : aqi <= 300 ? 'very_unhealthy' : 'hazardous');
    const pct = Math.min((aqi ?? 0) / 500, 1);
    const len = Math.PI * 22;

    return (
        <svg viewBox="0 0 56 34" className="h-9 w-14" aria-label={`AQI ${aqi ?? 'no data'}`}>
            <path d="M6 30a22 22 0 0 1 44 0" fill="none" stroke="#e4e8f0" strokeWidth="5" strokeLinecap="round" />
            <path d="M6 30a22 22 0 0 1 44 0" fill="none" stroke={style.bar} strokeWidth="5" strokeLinecap="round" strokeDasharray={`${len * Math.max(pct, 0.04)} ${len}`} />
            <text x="28" y="31" textAnchor="middle" fontSize="11" fontWeight="700" fill="#1d2433">
                {aqi ?? '–'}
            </text>
        </svg>
    );
}

function Flag({ code }) {
    if (!code) return <span className="inline-block h-4 w-6 rounded-sm bg-site-line" />;

    return (
        <img
            src={`https://flagcdn.com/w40/${code.toLowerCase()}.png`}
            alt={code}
            width="24"
            height="16"
            loading="lazy"
            className="h-4 w-6 rounded-sm object-cover ring-1 ring-black/5"
            onError={(e) => (e.currentTarget.style.visibility = 'hidden')}
        />
    );
}

export default function RankingTable({ stations, selectedId, onSelect }) {
    const { isFollowed, toggle } = useFollowed();
    const ranked = [...stations].sort((a, b) => (b.latest_reading?.us_aqi ?? -1) - (a.latest_reading?.us_aqi ?? -1));

    return (
        <section id="ranking" className="scroll-mt-24">
            <div className="border-b border-site-line pb-4">
                <p className="flex items-center gap-2 text-sm font-semibold text-site-ink">
                    <span className="size-2.5 rounded-full bg-rose-500" /> Live AQI Ranking
                </p>
                <h2 className="site-section-title mt-1">Monitored Stations, Most Polluted First</h2>
                <p className="font-display text-lg font-semibold text-brand">Real-time air quality ranking across the AtmosMonitor network</p>
            </div>

            <div className="site-card mt-6 overflow-x-auto p-3 sm:p-5">
                <table className="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr className="text-site-muted">
                            <th className="px-4 py-3 font-medium">Rank</th>
                            <th className="px-4 py-3 font-medium">Station</th>
                            <th className="px-4 py-3 text-center font-medium">AQI</th>
                            <th className="px-4 py-3 font-medium">AQI Status</th>
                            <th className="px-4 py-3 font-medium" title={`WHO 24-hour PM2.5 guideline: ${WHO_PM25_24H} µg/m³`}>
                                vs. WHO PM2.5 guideline ⓘ
                            </th>
                            <th className="px-4 py-3 text-center font-medium">Follow</th>
                        </tr>
                    </thead>
                    <tbody>
                        {ranked.map((s, i) => {
                            const r = s.latest_reading;
                            const style = categoryStyle(r?.category?.key);
                            const ratio = r?.pollutants?.pm2_5 != null ? r.pollutants.pm2_5 / WHO_PM25_24H : null;
                            const followed = isFollowed(s.id);

                            return (
                                <tr key={s.id} className={`transition-colors odd:bg-site-bg/70 hover:bg-brand-soft/60 ${s.id === selectedId ? '!bg-brand-soft' : ''}`}>
                                    <td className="rounded-l-xl px-4 py-2.5 text-site-muted">{i + 1}.</td>
                                    <td className="px-4 py-2.5">
                                        <span className="flex items-center gap-3">
                                            <Flag code={s.country_code} />
                                            {onSelect ? (
                                                <button type="button" onClick={() => onSelect(s.id)} className="text-left font-semibold text-site-ink hover:text-brand">
                                                    {[s.name, s.region, s.country].filter(Boolean).join(', ')}
                                                </button>
                                            ) : (
                                                <Link href={`/air-quality/${s.id}`} className="font-semibold text-site-ink hover:text-brand">
                                                    {[s.name, s.region, s.country].filter(Boolean).join(', ')}
                                                </Link>
                                            )}
                                        </span>
                                    </td>
                                    <td className="px-4 py-1.5 text-center">
                                        <span className="inline-flex">
                                            <ArcGauge aqi={r?.us_aqi} />
                                        </span>
                                    </td>
                                    <td className="px-4 py-2.5 font-semibold" style={{ color: style.text }}>
                                        {r?.category?.label ?? 'No data'}
                                    </td>
                                    <td className="px-4 py-2.5 text-site-muted">
                                        {ratio == null ? (
                                            '—'
                                        ) : ratio > 1 ? (
                                            <>
                                                <span className="font-display text-base font-bold" style={{ color: style.text }}>
                                                    {ratio.toFixed(1)}x
                                                </span>{' '}
                                                above guideline
                                            </>
                                        ) : (
                                            <span className="font-semibold text-emerald-700">Within guideline</span>
                                        )}
                                    </td>
                                    <td className="rounded-r-xl px-4 py-2.5 text-center">
                                        <button
                                            type="button"
                                            onClick={() => toggle(s.id)}
                                            aria-pressed={followed}
                                            aria-label={followed ? `Unfollow ${s.name}` : `Follow ${s.name}`}
                                            className={`inline-flex size-8 items-center justify-center rounded-full border ${followed ? 'border-rose-200 bg-rose-50 text-rose-500' : 'border-brand/40 text-brand hover:bg-brand-soft'}`}
                                        >
                                            <Icon name={followed ? 'heartFilled' : 'heart'} className="size-4" />
                                        </button>
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </section>
    );
}
