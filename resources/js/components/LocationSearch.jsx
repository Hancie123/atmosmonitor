import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const MIN_QUERY_LENGTH = 2;
const DEBOUNCE_MS = 300;

export default function LocationSearch() {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [status, setStatus] = useState('idle'); // idle | loading | done | error
    const [submitting, setSubmitting] = useState(null);
    const abortRef = useRef(null);

    useEffect(() => {
        const term = query.trim();

        if (term.length < MIN_QUERY_LENGTH) {
            setResults([]);
            setStatus('idle');
            return;
        }

        const timer = setTimeout(async () => {
            abortRef.current?.abort();
            const controller = new AbortController();
            abortRef.current = controller;
            setStatus('loading');

            try {
                const response = await fetch(`/admin/locations/search?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) throw new Error(`HTTP ${response.status}`);

                const { data } = await response.json();
                setResults(data);
                setStatus('done');
            } catch (error) {
                if (error.name !== 'AbortError') {
                    setStatus('error');
                }
            }
        }, DEBOUNCE_MS);

        return () => clearTimeout(timer);
    }, [query]);

    const track = (location) => {
        setSubmitting(location.external_id ?? `${location.latitude},${location.longitude}`);

        router.post('/admin/locations', location, {
            onFinish: () => {
                setSubmitting(null);
                setQuery('');
            },
        });
    };

    return (
        <div className="relative">
            <label htmlFor="location-search" className="sr-only">
                Search for a city
            </label>
            <div className="relative">
                <svg className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fillRule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clipRule="evenodd" />
                </svg>
                <input
                    id="location-search"
                    type="search"
                    autoComplete="off"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder="Search a city to start monitoring…"
                    className="block w-full rounded-lg border-0 bg-white py-3 pr-4 pl-10 text-sm shadow-sm ring-1 ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-600 focus:outline-none"
                />
            </div>

            {status !== 'idle' && (
                <div className="absolute z-20 mt-2 w-full overflow-hidden rounded-lg bg-white shadow-lg ring-1 ring-slate-200">
                    {status === 'loading' && <p className="px-4 py-3 text-sm text-slate-500">Searching…</p>}
                    {status === 'error' && <p className="px-4 py-3 text-sm text-red-600">Search is unavailable right now. Please try again.</p>}
                    {status === 'done' && results.length === 0 && <p className="px-4 py-3 text-sm text-slate-500">No matching locations.</p>}
                    {status === 'done' && results.length > 0 && (
                        <ul className="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                            {results.map((location) => {
                                const id = location.external_id ?? `${location.latitude},${location.longitude}`;

                                return (
                                    <li key={id}>
                                        <button
                                            type="button"
                                            disabled={submitting !== null}
                                            onClick={() => track(location)}
                                            className="flex w-full items-center justify-between gap-4 px-4 py-3 text-left hover:bg-slate-50 disabled:opacity-50"
                                        >
                                            <span>
                                                <span className="block text-sm font-medium text-slate-900">{location.name}</span>
                                                <span className="block text-xs text-slate-500">
                                                    {[location.region, location.country].filter(Boolean).join(', ')} · {location.latitude.toFixed(2)}, {location.longitude.toFixed(2)}
                                                </span>
                                            </span>
                                            <span className="shrink-0 text-xs font-medium text-sky-700">{submitting === id ? 'Adding…' : '+ Monitor'}</span>
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>
            )}
        </div>
    );
}
