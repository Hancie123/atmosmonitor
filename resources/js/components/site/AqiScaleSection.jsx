import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { AqiFace, Icon } from '@/components/site/Icons';
import { CATEGORY_STYLES } from '@/lib/aqi';
import { BREAKPOINTS, categoryRanges } from '@/lib/pollutants';

const TABS = ['aqi', 'pm2_5', 'pm10', 'ozone', 'carbon_monoxide', 'sulphur_dioxide', 'nitrogen_dioxide'];

const LEVELS = [
    { key: 'good', label: 'Good', text: 'Air is clean. Enjoy outdoor activities without health concerns.' },
    { key: 'moderate', label: 'Moderate', text: 'Acceptable for most people; unusually sensitive individuals may notice mild effects.' },
    { key: 'unhealthy_sensitive', label: 'Unhealthy for Sensitive Groups', text: 'Children, older adults and people with heart or lung conditions should reduce prolonged exertion.' },
    { key: 'unhealthy', label: 'Unhealthy', text: 'Everyone may experience effects. Limit time outdoors and wear a mask if you must go out.' },
    { key: 'very_unhealthy', label: 'Very Unhealthy', text: 'Health alert for everyone. Avoid outdoor activity and run an air purifier indoors.' },
    { key: 'hazardous', label: 'Hazardous', text: 'Emergency conditions. Stay indoors with windows closed and follow official advice.' },
];

export default function AqiScaleSection() {
    const [tab, setTab] = useState('aqi');
    const ranges = categoryRanges(tab);
    const unit = BREAKPOINTS[tab].unit;

    return (
        <section id="scale" className="scroll-mt-24">
            <div className="grid gap-4 border-b border-site-line pb-4 md:grid-cols-[1fr_1.2fr] md:items-end">
                <h2 className="site-section-title">Air Quality Index (AQI) Scale</h2>
                <p className="text-sm text-site-muted">Know which category your air falls into and what it means for your health. Breakpoints follow the US EPA standard.</p>
            </div>

            <div className="mt-6 grid gap-8 lg:grid-cols-[1fr_300px]">
                <div>
                    <div className="flex gap-1 overflow-x-auto rounded-2xl bg-site-line/60 p-1.5" role="tablist">
                        {TABS.map((t) => (
                            <button
                                key={t}
                                role="tab"
                                aria-selected={tab === t}
                                onClick={() => setTab(t)}
                                className={`min-w-[84px] flex-1 rounded-xl px-3 py-2 text-sm font-semibold whitespace-nowrap transition ${
                                    tab === t ? 'bg-white text-brand shadow-sm' : 'text-site-muted hover:text-site-ink'
                                }`}
                            >
                                {BREAKPOINTS[t].label}
                            </button>
                        ))}
                    </div>

                    <ul className="mt-5 space-y-3">
                        {LEVELS.map((level, i) => (
                            <li key={level.key} className="flex items-center gap-5 rounded-2xl bg-white px-5 py-3 ring-1 ring-site-line">
                                <span className="size-4 shrink-0 rounded" style={{ backgroundColor: CATEGORY_STYLES[level.key].bar }} />
                                <div className="w-44 shrink-0">
                                    <p className="font-display font-bold text-site-ink">{level.label}</p>
                                    <p className="text-sm text-site-muted">
                                        ({ranges[i]}
                                        {unit && ` ${unit}`})
                                    </p>
                                </div>
                                <p className="flex-1 text-sm text-site-ink/80">{level.text}</p>
                                <AqiFace category={level.key} className="hidden size-12 shrink-0 sm:block" />
                            </li>
                        ))}
                    </ul>
                </div>

                <SensorNodeCard />
            </div>
        </section>
    );
}

/** Promotes the project's own ESP32 ground-sensor node. */
function SensorNodeCard() {
    return (
        <aside id="sensor-node" className="relative h-fit scroll-mt-24 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-brand-dark p-6 text-white lg:sticky lg:top-24">
            <div className="absolute -top-16 -right-16 size-48 rounded-full bg-brand/30 blur-2xl" />
            <p className="relative text-xs font-semibold tracking-widest text-sky-300 uppercase">Ground sensor network</p>
            <h3 className="relative mt-2 font-display text-2xl font-bold">AtmosMonitor Node</h3>
            <p className="relative mt-1 text-sm text-white/70">ESP32-based outdoor air-quality station</p>

            {/* Device illustration */}
            <div className="relative mx-auto my-6 w-44 rounded-2xl bg-white/95 p-3 text-site-ink shadow-xl">
                <div className="rounded-lg bg-slate-900 p-2.5 text-white">
                    <div className="flex justify-between text-[8px] text-white/60">
                        <span>OUTDOOR</span>
                        <span>● LIVE</span>
                    </div>
                    <p className="mt-1 font-display text-2xl leading-none font-extrabold text-amber-300">87</p>
                    <p className="text-[8px] text-white/60">US AQI · PM2.5 28.4</p>
                    <div className="mt-2 grid grid-cols-3 gap-1 text-center text-[8px]">
                        {[
                            ['22.6°', 'TEMP'],
                            ['54%', 'RH'],
                            ['-61', 'dBm'],
                        ].map(([v, l]) => (
                            <span key={l} className="rounded bg-white/10 py-0.5">
                                <b className="block text-[10px]">{v}</b>
                                {l}
                            </span>
                        ))}
                    </div>
                </div>
                <div className="mt-2 flex items-center justify-center gap-1 text-[9px] font-semibold text-site-muted">
                    <Icon name="chip" className="size-3" /> ESP32 · PMS5003 · DHT22
                </div>
            </div>

            <ul className="relative space-y-2 text-sm text-white/85">
                {['Laser PM1.0 / PM2.5 / PM10 sensing', 'Temperature & humidity', 'Wi-Fi, reports every 60 seconds', 'Offline buffering & secure token auth'].map((f) => (
                    <li key={f} className="flex gap-2">
                        <span className="text-sky-300">✓</span>
                        {f}
                    </li>
                ))}
            </ul>

            <Link href="/admin/login" className="relative mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-site-ink hover:bg-sky-50">
                Register a node <Icon name="arrow" className="size-4" />
            </Link>
        </aside>
    );
}
