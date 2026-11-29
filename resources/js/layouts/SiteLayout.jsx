import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Icon } from '@/components/site/Icons';

function BrandMark() {
    return (
        <Link href="/" className="flex items-center gap-2.5" aria-label="AtmosMonitor home">
            <svg viewBox="0 0 36 36" className="size-9" aria-hidden="true">
                <circle cx="18" cy="18" r="17" fill="#1f6feb" />
                <path d="M8 14h13a3.5 3.5 0 1 0-3.5-3.5M8 19h17a3.5 3.5 0 1 1-3.5 3.5M8 24h8" fill="none" stroke="#fff" strokeWidth="2.4" strokeLinecap="round" />
            </svg>
            <span className="font-display text-xl font-extrabold tracking-tight text-site-ink">
                Atmos<span className="text-brand">Monitor</span>
            </span>
        </Link>
    );
}

function StationSearch() {
    const { siteStations = [] } = usePage().props;
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const ref = useRef(null);

    const term = query.trim().toLowerCase();
    const results = term
        ? siteStations.filter((s) => [s.name, s.region, s.country].filter(Boolean).join(' ').toLowerCase().includes(term)).slice(0, 8)
        : siteStations.slice(0, 8);

    useEffect(() => {
        const close = (e) => ref.current && !ref.current.contains(e.target) && setOpen(false);
        document.addEventListener('mousedown', close);
        return () => document.removeEventListener('mousedown', close);
    }, []);

    const go = (station) => {
        setOpen(false);
        setQuery('');
        router.visit(`/air-quality/${station.id}`);
    };

    const onKeyDown = (e) => {
        if (e.key === 'ArrowDown') setActive((i) => Math.min(i + 1, results.length - 1));
        else if (e.key === 'ArrowUp') setActive((i) => Math.max(i - 1, 0));
        else if (e.key === 'Enter' && results[active]) go(results[active]);
        else if (e.key === 'Escape') setOpen(false);
    };

    return (
        <div ref={ref} className="relative w-full max-w-md">
            <Icon name="search" className="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-site-muted" />
            <input
                type="search"
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                    setOpen(true);
                    setActive(0);
                }}
                onFocus={() => setOpen(true)}
                onKeyDown={onKeyDown}
                placeholder="Search a monitored city or country"
                aria-label="Search stations"
                className="w-full rounded-xl border border-site-line bg-site-bg/60 py-2.5 pr-10 pl-11 text-sm text-site-ink placeholder:text-site-muted focus:border-brand focus:bg-white focus:ring-2 focus:ring-brand/15 focus:outline-none"
            />
            <Icon name="pin" className="pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2 text-brand" />

            {open && (
                <ul className="absolute z-[1100] mt-2 max-h-80 w-full overflow-y-auto rounded-xl bg-white py-1.5 shadow-xl ring-1 ring-site-line">
                    {results.length === 0 && <li className="px-4 py-3 text-sm text-site-muted">No monitored station matches “{query}”.</li>}
                    {results.map((s, i) => (
                        <li key={s.id}>
                            <button
                                type="button"
                                onMouseEnter={() => setActive(i)}
                                onClick={() => go(s)}
                                className={`flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm ${i === active ? 'bg-brand-soft' : ''}`}
                            >
                                <Icon name="pin" className="size-4 shrink-0 text-site-muted" />
                                <span>
                                    <span className="font-semibold text-site-ink">{s.name}</span>
                                    <span className="text-site-muted">, {[s.region, s.country].filter(Boolean).join(', ')}</span>
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export default function SiteLayout({ children }) {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col bg-site-bg font-display text-site-ink">
            <header className="sticky top-0 z-[1000] border-b border-site-line bg-white/95 backdrop-blur">
                <div className="mx-auto flex h-[72px] max-w-7xl items-center gap-6 px-4 sm:px-6">
                    <BrandMark />
                    <div className="hidden flex-1 md:block">
                        <StationSearch />
                    </div>
                    <nav className="ml-auto hidden items-center gap-6 text-sm font-semibold text-site-ink/80 lg:flex">
                        <a href="/#ranking" className="hover:text-brand">
                            Ranking
                        </a>
                        <a href="/#scale" className="hover:text-brand">
                            AQI Scale
                        </a>
                        <a href="/#sensor-node" className="hover:text-brand">
                            Sensor Node
                        </a>
                    </nav>
                    <Link
                        href={auth.user ? '/admin' : '/admin/login'}
                        className="ml-auto inline-flex items-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-brand-dark lg:ml-0"
                    >
                        {auth.user ? 'Dashboard' : 'Login'}
                        <span className="flex size-5 items-center justify-center rounded-full bg-white/20">
                            <Icon name="chevron" className="size-3.5" />
                        </span>
                    </Link>
                </div>
                <div className="border-t border-site-line px-4 py-2 md:hidden">
                    <StationSearch />
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="mt-20 bg-site-ink text-white/70">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4">
                    <div className="md:col-span-2">
                        <p className="font-display text-xl font-extrabold text-white">
                            Atmos<span className="text-sky-400">Monitor</span>
                        </p>
                        <p className="mt-3 max-w-sm text-sm leading-relaxed">
                            Real-time air quality monitoring that combines Copernicus atmospheric data with on-the-ground ESP32 sensor measurements.
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-bold tracking-widest text-white/40 uppercase">Explore</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <a href="/#ranking" className="hover:text-white">
                                    Live ranking
                                </a>
                            </li>
                            <li>
                                <a href="/#scale" className="hover:text-white">
                                    AQI scale
                                </a>
                            </li>
                            <li>
                                <a href="/#sensor-node" className="hover:text-white">
                                    Sensor node
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <p className="text-xs font-bold tracking-widest text-white/40 uppercase">Data</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            <li>
                                <a href="https://open-meteo.com/" target="_blank" rel="noreferrer" className="hover:text-white">
                                    Open-Meteo · CAMS (CC BY 4.0)
                                </a>
                            </li>
                            <li>US EPA AQI breakpoints</li>
                            <li>WHO 2021 guidelines</li>
                        </ul>
                    </div>
                </div>
                <div className="border-t border-white/10">
                    <div className="mx-auto flex max-w-7xl flex-wrap justify-between gap-2 px-4 py-5 text-xs text-white/40 sm:px-6">
                        <span>© {new Date().getFullYear()} AtmosMonitor. All rights reserved.</span>
                        <span>Readings are indicative and not a substitute for official health advisories.</span>
                    </div>
                </div>
            </footer>
        </div>
    );
}
