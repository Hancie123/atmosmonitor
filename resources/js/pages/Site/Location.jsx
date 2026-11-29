import { Head, Link, router } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useState } from 'react';
import AqiHeroCard from '@/components/site/AqiHeroCard';
import AqiScaleSection from '@/components/site/AqiScaleSection';
import HealthTips from '@/components/site/HealthTips';
import HistoryChart from '@/components/site/HistoryChart';
import PollutantCards from '@/components/site/PollutantCards';
import TrendChart from '@/components/TrendChart';
import { categoryStyle } from '@/lib/aqi';
import { formatNumber, formatRelative } from '@/lib/format';
import { SENSOR_METRICS } from '@/lib/sensors';

const StationMap = lazy(() => import('@/components/site/StationMap'));

export default function Location({ location, history, sensorHistory, forecast, weather, stations }) {
    const [mounted, setMounted] = useState(false);
    useEffect(() => setMounted(true), []);
    const sensor = location.latest_sensor_reading;

    return (
        <>
            <Head title={`${location.name} Air Quality Index (AQI)`} />

            <section className="relative">
                <div className="h-[300px] w-full sm:h-[360px]">
                    {mounted ? (
                        <Suspense fallback={<div className="h-full animate-pulse bg-[#e8edf3]" />}>
                            <StationMap stations={stations} selectedId={location.id} onSelect={(id) => router.visit(`/air-quality/${id}`)} className="h-full" />
                        </Suspense>
                    ) : (
                        <div className="h-full animate-pulse bg-[#e8edf3]" />
                    )}
                </div>
            </section>

            <div className="relative z-10 mx-auto -mt-24 max-w-7xl px-4 sm:px-6">
                <nav className="mb-3 text-sm font-semibold">
                    <Link href="/" className="rounded-lg bg-white/90 px-3 py-1.5 text-site-muted shadow-sm ring-1 ring-site-line hover:text-brand">
                        ← All stations
                    </Link>
                </nav>
                <AqiHeroCard station={location} weather={weather} weatherLoading={weather === undefined} reportHref={`/air-quality/${location.id}`} />
            </div>

            <div className="mx-auto mt-16 max-w-7xl space-y-16 px-4 sm:px-6">
                <PollutantCards pollutants={location.latest_reading?.pollutants} stationName={location.name} />

                <HistoryChart points={history} forecast={forecast ?? null} stationName={location.name} timeZone={location.timezone} />

                {/* Ground sensor */}
                <section>
                    <div className="border-b border-site-line pb-4">
                        <h2 className="site-section-title">Ground Sensor Readings</h2>
                        <p className="font-display text-lg font-semibold text-brand">
                            {sensor ? `AtmosMonitor ESP32 node · updated ${formatRelative(sensor.measured_at)}` : 'No ground sensor installed at this station yet'}
                        </p>
                    </div>
                    {sensor ? (
                        <div className="mt-6 grid gap-6 lg:grid-cols-[320px_1fr]">
                            <div className="grid grid-cols-2 gap-3">
                                <div className="col-span-2 rounded-2xl p-5 text-white" style={{ backgroundColor: categoryStyle(sensor.category?.key).text }}>
                                    <p className="text-sm font-semibold text-white/80">Sensor AQI (instant)</p>
                                    <p className="font-display text-5xl font-extrabold">{sensor.us_aqi ?? '—'}</p>
                                    <p className="font-semibold">{sensor.category?.label ?? '—'}</p>
                                </div>
                                {SENSOR_METRICS.filter((m) => sensor.metrics?.[m.key] != null).map((m) => (
                                    <div key={m.key} className="rounded-2xl bg-white p-4 ring-1 ring-site-line">
                                        <p className="text-xs font-semibold text-site-muted">{m.label}</p>
                                        <p className="font-display text-2xl font-bold">
                                            {formatNumber(sensor.metrics[m.key], m.digits)} <span className="text-xs font-medium text-site-muted">{m.unit}</span>
                                        </p>
                                    </div>
                                ))}
                            </div>
                            <div className="site-card p-5">
                                <p className="mb-3 text-sm font-semibold text-site-muted">Sensor AQI trend</p>
                                <TrendChart points={sensorHistory} timeZone={location.timezone} />
                            </div>
                        </div>
                    ) : (
                        <p className="mt-6 rounded-2xl border border-dashed border-site-line bg-white p-8 text-center text-sm text-site-muted">
                            Readings on this page come from the regional atmospheric model.
                        </p>
                    )}
                </section>

                <HealthTips category={location.latest_reading?.category} stationName={location.name} />

                <AqiScaleSection />
            </div>
        </>
    );
}
