import { Deferred } from '@inertiajs/react';
import AqiBadge from '@/components/AqiBadge';
import PollutantGrid from '@/components/PollutantGrid';
import SensorPanel from '@/components/SensorPanel';
import TrendChart from '@/components/TrendChart';
import { categoryStyle } from '@/lib/aqi';
import { formatDateTime, formatRelative } from '@/lib/format';

/**
 * Shared location view for the public website and the admin panel.
 */
export default function LocationDetail({ location, history, sensorHistory, forecast, actions = null }) {
    const reading = location.latest_reading;
    const style = categoryStyle(reading?.category?.key);

    return (
        <>
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">{location.name}</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        {[location.region, location.country].filter(Boolean).join(', ')} · {location.latitude.toFixed(3)}, {location.longitude.toFixed(3)} ·{' '}
                        {location.timezone}
                    </p>
                </div>
                {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
            </header>

            <section className={`mt-6 grid gap-6 rounded-xl border-l-4 bg-white p-6 shadow-sm ring-1 ring-slate-200 md:grid-cols-[auto_1fr] ${style.accent}`}>
                <div>
                    <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">Current US AQI</p>
                    <p className="text-6xl font-bold tabular-nums">{reading?.us_aqi ?? '—'}</p>
                    <div className="mt-2">
                        <AqiBadge category={reading?.category} size="lg" />
                    </div>
                </div>
                <div className="space-y-3 md:border-l md:border-slate-100 md:pl-6">
                    <p className="text-sm text-slate-700">{reading?.category?.advice ?? 'No reading recorded for this location yet.'}</p>
                    <dl className="grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-slate-500 sm:grid-cols-3">
                        <div>
                            <dt>European AQI</dt>
                            <dd className="font-medium text-slate-800">{reading?.european_aqi ?? '—'}</dd>
                        </div>
                        <div>
                            <dt>Measured at</dt>
                            <dd className="font-medium text-slate-800">{formatDateTime(reading?.measured_at, location.timezone)}</dd>
                        </div>
                        <div>
                            <dt>Last synced</dt>
                            <dd className="font-medium text-slate-800">{formatRelative(location.last_synced_at)}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section className="mt-8">
                <h2 className="mb-3 text-sm font-semibold text-slate-900">Pollutant concentrations (regional model)</h2>
                <PollutantGrid pollutants={reading?.pollutants} />
            </section>

            <section className="mt-8">
                <h2 className="mb-3 text-sm font-semibold text-slate-900">On-site sensor (ESP32)</h2>
                <SensorPanel latest={location.latest_sensor_reading} history={sensorHistory} timeZone={location.timezone} />
            </section>

            <section className="mt-8 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div className="mb-4 flex items-baseline justify-between">
                    <h2 className="text-sm font-semibold text-slate-900">Hourly trend</h2>
                    <span className="text-xs text-slate-500">Observed history and 48h forecast · {location.timezone}</span>
                </div>
                <Deferred data="forecast" fallback={<TrendChart points={history} timeZone={location.timezone} />}>
                    <TrendChart
                        points={[...history, ...(forecast ?? []).map((point) => ({ ...point, forecast: true }))]}
                        timeZone={location.timezone}
                    />
                </Deferred>
            </section>
        </>
    );
}
