import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmButton from '@/components/ConfirmButton';
import LocationDetail from '@/components/LocationDetail';

export default function Show({ location, history, sensorHistory, forecast }) {
    const [busy, setBusy] = useState(false);

    const refresh = () => {
        router.post(`/admin/locations/${location.id}/refresh`, {}, {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });
    };

    const actions = (
        <>
            <a
                href={`/air-quality/${location.id}`}
                target="_blank"
                rel="noreferrer"
                className="rounded-lg bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-slate-300 ring-inset hover:bg-slate-50"
            >
                Public page ↗
            </a>
            <button
                type="button"
                onClick={refresh}
                disabled={busy}
                className="rounded-lg bg-sky-600 px-3.5 py-2 text-sm font-medium text-white shadow-sm hover:bg-sky-500 disabled:opacity-60"
            >
                {busy ? 'Refreshing…' : 'Refresh now'}
            </button>
            <ConfirmButton label="Stop monitoring" prompt="Delete all readings?" onConfirm={() => router.delete(`/admin/locations/${location.id}`)} />
        </>
    );

    return (
        <>
            <Head title={location.name} />

            <nav className="mb-4 text-sm">
                <Link href="/admin/locations" className="text-slate-500 hover:text-slate-700">
                    ← Locations
                </Link>
            </nav>

            <LocationDetail location={location} history={history} sensorHistory={sensorHistory} forecast={forecast} actions={actions} />
        </>
    );
}
