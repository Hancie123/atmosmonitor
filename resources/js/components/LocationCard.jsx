import { Link } from '@inertiajs/react';
import AqiBadge from '@/components/AqiBadge';
import { categoryStyle } from '@/lib/aqi';
import { formatNumber, formatRelative } from '@/lib/format';

/**
 * @param {{ location: object, href: string, action?: React.ReactNode }} props
 */
export default function LocationCard({ location, href, action = null }) {
    const reading = location.latest_reading;
    const sensor = location.latest_sensor_reading;
    const style = categoryStyle(reading?.category?.key);

    return (
        <Link
            href={href}
            className={`block h-full rounded-xl border-l-4 bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:shadow-md ${style.accent}`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="truncate font-semibold text-slate-900">{location.name}</h3>
                    <p className="truncate text-xs text-slate-500">{[location.region, location.country].filter(Boolean).join(', ')}</p>
                </div>
                {action}
            </div>

            <div className="mt-4 flex items-end justify-between">
                <div>
                    <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">US AQI</p>
                    <p className="text-4xl font-bold tabular-nums">{reading?.us_aqi ?? '—'}</p>
                </div>
                <AqiBadge category={reading?.category} />
            </div>

            <div className="mt-4 flex justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500">
                <span>
                    PM2.5 <span className="font-medium text-slate-700">{formatNumber(reading?.pollutants?.pm2_5)}</span> µg/m³
                </span>
                {sensor ? (
                    <span className="flex items-center gap-1 font-medium text-sky-700" title="Latest on-site sensor AQI">
                        <span className="size-1.5 rounded-full bg-sky-500" /> Sensor AQI {sensor.us_aqi ?? '—'}
                    </span>
                ) : (
                    <span>Updated {formatRelative(location.last_synced_at)}</span>
                )}
            </div>
        </Link>
    );
}
