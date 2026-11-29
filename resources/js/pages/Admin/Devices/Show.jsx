import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmButton from '@/components/ConfirmButton';
import DeviceStatusBadge from '@/components/DeviceStatusBadge';
import SensorPanel from '@/components/SensorPanel';
import { formatDateTime } from '@/lib/format';

export default function Show({ device, history, locations, apiEndpoint }) {
    const { flash } = usePage().props;
    const timeZone = undefined; // viewer's local time

    const assignLocation = (event) => {
        router.patch(`/admin/devices/${device.uuid}`, { location_id: event.target.value || null }, { preserveScroll: true });
    };

    return (
        <>
            <Head title={device.name} />

            <nav className="mb-4 text-sm">
                <Link href="/admin/devices" className="text-slate-500 hover:text-slate-700">
                    ← Devices
                </Link>
            </nav>

            <header className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div className="flex items-center gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight">{device.name}</h1>
                        <DeviceStatusBadge status={device.status} />
                    </div>
                    <p className="mt-1 font-mono text-xs text-slate-500">{device.uuid}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <ConfirmButton label="Rotate token" prompt="Invalidate current token?" tone="neutral" onConfirm={() => router.post(`/admin/devices/${device.uuid}/rotate-token`)} />
                    {device.status !== 'revoked' && (
                        <ConfirmButton label="Revoke access" prompt="Block this device?" onConfirm={() => router.post(`/admin/devices/${device.uuid}/revoke`)} />
                    )}
                    <ConfirmButton label="Delete" prompt="Delete device and readings?" onConfirm={() => router.delete(`/admin/devices/${device.uuid}`)} />
                </div>
            </header>

            {flash?.device_token && <TokenReveal token={flash.device_token} endpoint={apiEndpoint} />}

            <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_300px]">
                <SensorPanel latest={device.latest_reading} history={history} timeZone={timeZone} emptyMessage="No telemetry received yet. Flash the firmware with this device's token to begin." />

                <aside className="h-fit space-y-4 rounded-xl bg-white p-5 text-sm shadow-sm ring-1 ring-slate-200">
                    <div>
                        <label htmlFor="location" className="block text-xs font-medium text-slate-500">
                            Assigned location
                        </label>
                        <select
                            id="location"
                            value={device.location?.id ?? ''}
                            onChange={assignLocation}
                            className="mt-1 block w-full rounded-lg border-0 px-3 py-2 text-sm ring-1 ring-slate-300 focus:ring-2 focus:ring-sky-600 focus:outline-none"
                        >
                            <option value="">Unassigned</option>
                            {locations.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.name}
                                </option>
                            ))}
                        </select>
                        <p className="mt-1 text-xs text-slate-400">New readings are attributed to this location.</p>
                    </div>
                    <dl className="space-y-2 border-t border-slate-100 pt-4">
                        <Row label="Model" value={device.model} />
                        <Row label="Firmware" value={device.firmware_version ?? '—'} />
                        <Row label="Last IP" value={device.last_ip ?? '—'} />
                        <Row label="Last seen" value={formatDateTime(device.last_seen_at, timeZone)} />
                        <Row label="Registered" value={formatDateTime(device.created_at, timeZone)} />
                        {device.revoked_at && <Row label="Revoked" value={formatDateTime(device.revoked_at, timeZone)} />}
                    </dl>
                </aside>
            </div>
        </>
    );
}

function Row({ label, value }) {
    return (
        <div className="flex justify-between gap-3">
            <dt className="text-slate-500">{label}</dt>
            <dd className="truncate text-right font-medium text-slate-800">{value}</dd>
        </div>
    );
}

function TokenReveal({ token, endpoint }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(token);
        setCopied(true);
    };

    return (
        <section className="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-5">
            <h2 className="text-sm font-semibold text-amber-900">Device token — copy it now</h2>
            <p className="mt-1 text-sm text-amber-800">This token is shown only once. Put it in the firmware's <code>config.h</code>.</p>
            <div className="mt-3 flex flex-wrap items-center gap-2">
                <code className="rounded-lg bg-white px-3 py-2 font-mono text-sm text-slate-900 ring-1 ring-amber-200 select-all">{token}</code>
                <button type="button" onClick={copy} className="rounded-lg bg-amber-600 px-3 py-2 text-sm font-medium text-white hover:bg-amber-500">
                    {copied ? 'Copied' : 'Copy'}
                </button>
            </div>
            <pre className="mt-4 overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">
                {`#define ATMOS_API_URL   "${endpoint}"\n#define ATMOS_API_TOKEN "${token}"`}
            </pre>
        </section>
    );
}
