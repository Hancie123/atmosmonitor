import { Head, router } from '@inertiajs/react';
import LocationCard from '@/components/LocationCard';
import LocationSearch from '@/components/LocationSearch';

export default function Index({ locations }) {
    return (
        <>
            <Head title="Locations" />

            <section className="mb-8">
                <h1 className="text-2xl font-semibold tracking-tight">Locations</h1>
                <p className="mt-1 text-sm text-slate-600">Add the places to monitor. Each location is published on the public website.</p>
                <div className="mt-6 max-w-xl">
                    <LocationSearch />
                </div>
            </section>

            {locations.length === 0 ? (
                <div className="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <h2 className="text-base font-semibold text-slate-900">No locations monitored yet</h2>
                    <p className="mt-1 text-sm text-slate-500">Search for a city above to begin collecting air quality readings.</p>
                </div>
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {locations.map((location) => (
                        <li key={location.id}>
                            <LocationCard location={location} href={`/admin/locations/${location.id}`} action={<FavoriteToggle location={location} />} />
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}

function FavoriteToggle({ location }) {
    const toggle = (event) => {
        event.preventDefault();
        router.patch(`/admin/locations/${location.id}/favorite`, {}, { preserveScroll: true });
    };

    return (
        <button
            type="button"
            onClick={toggle}
            aria-label={location.is_favorite ? 'Remove from favourites' : 'Add to favourites'}
            className={`text-lg leading-none ${location.is_favorite ? 'text-amber-400' : 'text-slate-300 hover:text-slate-400'}`}
        >
            ★
        </button>
    );
}
