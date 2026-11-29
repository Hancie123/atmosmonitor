import AqiBadge from '@/components/AqiBadge';
import TrendChart from '@/components/TrendChart';
import { formatDateTime, formatNumber, formatRelative } from '@/lib/format';
import { SENSOR_METRICS } from '@/lib/sensors';

/**
 * Latest on-site sensor values plus a PM-derived AQI trend.
 */
export default function SensorPanel({ latest, history = [], timeZone, emptyMessage = 'No on-site sensor is reporting for this location.' }) {
    if (!latest) {
        return (
            <div className="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-sm text-slate-500">{emptyMessage}</div>
        );
    }

    const metrics = SENSOR_METRICS.filter(({ key }) => latest.metrics?.[key] !== null && latest.metrics?.[key] !== undefined);

    return (
        <div className="space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span className="text-3xl font-bold tabular-nums">{latest.us_aqi ?? '—'}</span>
                    <div>
                        <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">Sensor AQI (instant)</p>
                        <AqiBadge category={latest.category} />
                    </div>
                </div>
                <p className="text-xs text-slate-500" title={formatDateTime(latest.measured_at, timeZone)}>
                    Last reading {formatRelative(latest.measured_at)}
                </p>
            </div>

            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                {metrics.map(({ key, label, unit, digits }) => (
                    <div key={key} className="rounded-lg bg-slate-50 p-3">
                        <dt className="text-xs text-slate-500">{label}</dt>
                        <dd className="mt-0.5 text-lg font-semibold tabular-nums text-slate-900">
                            {formatNumber(latest.metrics[key], digits)} <span className="text-xs font-normal text-slate-500">{unit}</span>
                        </dd>
                    </div>
                ))}
            </dl>

            {history.length > 1 && (
                <div>
                    <p className="mb-2 text-xs font-medium text-slate-500">Sensor AQI trend</p>
                    <TrendChart points={history} timeZone={timeZone} />
                </div>
            )}
        </div>
    );
}
