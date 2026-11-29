import { Head, Link, useForm } from '@inertiajs/react';
import DeviceStatusBadge from '@/components/DeviceStatusBadge';
import { formatRelative } from '@/lib/format';

const INPUT = 'mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm shadow-sm ring-1 ring-slate-300 focus:ring-2 focus:ring-sky-600 focus:outline-none';

export default function Index({ devices, locations, apiEndpoint }) {
    const form = useForm({ name: '', model: 'ESP32', location_id: '' });

    const submit = (event) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, location_id: data.location_id || null })).post('/admin/devices');
    };

    return (
        <>
            <Head title="Devices" />

            <h1 className="text-2xl font-semibold tracking-tight">Devices</h1>
            <p className="mt-1 text-sm text-slate-600">
                Register ESP32 sensor nodes. Each device authenticates to <code className="rounded bg-slate-100 px-1 py-0.5 text-xs">{apiEndpoint}</code> with its own
                bearer token.
            </p>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                <section className="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                    {devices.length === 0 ? (
                        <p className="px-6 py-16 text-center text-sm text-slate-500">No devices registered yet.</p>
                    ) : (
                        <table className="min-w-full divide-y divide-slate-200 text-sm">
                            <thead className="bg-slate-50 text-left text-xs font-medium tracking-wide text-slate-500 uppercase">
                                <tr>
                                    <th className="px-4 py-3">Device</th>
                                    <th className="px-4 py-3">Location</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Last seen</th>
                                    <th className="px-4 py-3 text-right">Sensor AQI</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {devices.map((d) => (
                                    <tr key={d.uuid} className="hover:bg-slate-50">
                                        <td className="px-4 py-3">
                                            <Link href={`/admin/devices/${d.uuid}`} className="font-medium text-slate-900 hover:text-sky-700">
                                                {d.name}
                                            </Link>
                                            <p className="text-xs text-slate-500">
                                                {d.model}
                                                {d.firmware_version && ` · fw ${d.firmware_version}`}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-slate-600">{d.location?.name ?? <span className="text-slate-400">Unassigned</span>}</td>
                                        <td className="px-4 py-3">
                                            <DeviceStatusBadge status={d.status} />
                                        </td>
                                        <td className="px-4 py-3 text-slate-600">{formatRelative(d.last_seen_at)}</td>
                                        <td className="px-4 py-3 text-right font-semibold tabular-nums">{d.latest_reading?.us_aqi ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                <section className="h-fit rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 className="text-sm font-semibold text-slate-900">Register a device</h2>
                    <form onSubmit={submit} className="mt-4 space-y-4">
                        <div>
                            <label htmlFor="name" className="block text-sm font-medium text-slate-700">
                                Name
                            </label>
                            <input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Rooftop node 1" className={INPUT} />
                            {form.errors.name && <p className="mt-1 text-xs text-red-600">{form.errors.name}</p>}
                        </div>
                        <div>
                            <label htmlFor="model" className="block text-sm font-medium text-slate-700">
                                Hardware model
                            </label>
                            <input id="model" value={form.data.model} onChange={(e) => form.setData('model', e.target.value)} className={INPUT} />
                        </div>
                        <div>
                            <label htmlFor="location" className="block text-sm font-medium text-slate-700">
                                Location
                            </label>
                            <select id="location" value={form.data.location_id} onChange={(e) => form.setData('location_id', e.target.value)} className={INPUT}>
                                <option value="">Unassigned</option>
                                {locations.map((l) => (
                                    <option key={l.id} value={l.id}>
                                        {l.name}
                                    </option>
                                ))}
                            </select>
                            {form.errors.location_id && <p className="mt-1 text-xs text-red-600">{form.errors.location_id}</p>}
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-500 disabled:opacity-60"
                        >
                            Register &amp; generate token
                        </button>
                    </form>
                </section>
            </div>
        </>
    );
}
