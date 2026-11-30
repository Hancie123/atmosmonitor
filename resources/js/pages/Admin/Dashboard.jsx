import { Head, Link } from '@inertiajs/react';
import AqiBadge from '@/components/AqiBadge';
import DeviceStatusBadge from '@/components/DeviceStatusBadge';
import { formatNumber, formatRelative } from '@/lib/format';

export default function Dashboard({ stats, locations, devices, alerts, alertsEnabled }) {
    return (
        <>
            <Head title="Admin overview" />

            <h1 className="text-2xl font-semibold tracking-tight">Overview</h1>
            <p className="mt-1 text-sm text-slate-600">System status across monitored locations and field devices.</p>

            <dl className="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
                <Tile label="Locations" value={stats.locations} />
                <Tile label="AQI above 100" value={stats.unhealthy_locations} tone={stats.unhealthy_locations ? 'warn' : undefined} />
                <Tile label="Devices" value={stats.devices_total} />
                <Tile label="Devices online" value={`${stats.devices_online}/${stats.devices_total}`} />
                <Tile label="Sensor readings (24h)" value={formatNumber(stats.readings_24h, 0)} />
            </dl>

            <div className="mt-8 grid gap-6 lg:grid-cols-2">
                <Panel title="Locations" href="/admin/locations">
                    {locations.length === 0 ? (
                        <Empty text="No locations yet." />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {locations.map((l) => (
                                <li key={l.id}>
                                    <Link href={`/admin/locations/${l.id}`} className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-medium text-slate-900">{l.name}</span>
                                            <span className="block text-xs text-slate-500">Synced {formatRelative(l.last_synced_at)}</span>
                                        </span>
                                        <span className="flex items-center gap-3">
                                            <span className="text-lg font-semibold tabular-nums">{l.latest_reading?.us_aqi ?? '—'}</span>
                                            <AqiBadge category={l.latest_reading?.category} />
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel title="Devices" href="/admin/devices">
                    {devices.length === 0 ? (
                        <Empty text="No devices registered." />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {devices.map((d) => (
                                <li key={d.uuid}>
                                    <Link href={`/admin/devices/${d.uuid}`} className="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-medium text-slate-900">{d.name}</span>
                                            <span className="block truncate text-xs text-slate-500">
                                                {d.location?.name ?? 'Unassigned'} · seen {formatRelative(d.last_seen_at)}
                                            </span>
                                        </span>
                                        <DeviceStatusBadge status={d.status} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>

            {alertsEnabled && (
                <div className="mt-6">
                    <Panel title="Recent AQI alerts">
                        <AlertList alerts={alerts} />
                    </Panel>
                </div>
            )}
        </>
    );
}

function AlertList({ alerts }) {
    if (!alerts) {
        return (
            <div className="animate-pulse space-y-3 px-5 py-4">
                <div className="h-4 w-3/4 rounded bg-slate-200" />
                <div className="h-4 w-1/2 rounded bg-slate-200" />
            </div>
        );
    }

    if (alerts.length === 0) {
        return <Empty text="No alerts. All sensors are within healthy limits (or the alerts service is unavailable)." />;
    }

    return (
        <ul className="divide-y divide-slate-100">
            {alerts.map((a) => (
                <li key={a.id} className="flex items-center justify-between gap-3 px-5 py-3">
                    <span className="min-w-0">
                        <span className="block truncate text-sm font-medium text-slate-900">{a.device_name}</span>
                        <span className="block truncate text-xs text-slate-500">
                            {a.location_name ?? 'Unassigned'} · {formatRelative(a.recorded_at)}
                        </span>
                    </span>
                    <span className="flex items-center gap-3">
                        <span className="text-lg font-semibold tabular-nums">{a.us_aqi}</span>
                        <AqiBadge category={a.category} />
                    </span>
                </li>
            ))}
        </ul>
    );
}

function Tile({ label, value, tone }) {
    return (
        <div className={`rounded-xl bg-white p-5 shadow-sm ring-1 ${tone === 'warn' ? 'ring-orange-300' : 'ring-slate-200'}`}>
            <dt className="text-xs font-medium text-slate-500">{label}</dt>
            <dd className={`mt-1 text-2xl font-semibold tabular-nums ${tone === 'warn' ? 'text-orange-600' : 'text-slate-900'}`}>{value}</dd>
        </div>
    );
}

function Panel({ title, href, children }) {
    return (
        <section className="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
            <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h2 className="text-sm font-semibold text-slate-900">{title}</h2>
                {href && (
                    <Link href={href} className="text-xs font-medium text-sky-700 hover:text-sky-600">
                        Manage →
                    </Link>
                )}
            </div>
            {children}
        </section>
    );
}

function Empty({ text }) {
    return <p className="px-5 py-8 text-center text-sm text-slate-500">{text}</p>;
}
