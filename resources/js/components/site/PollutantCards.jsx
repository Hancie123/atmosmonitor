import { Icon } from '@/components/site/Icons';
import { categoryStyle } from '@/lib/aqi';
import { formatNumber } from '@/lib/format';
import { pollutantCategory } from '@/lib/pollutants';

const ITEMS = [
    { key: 'pm2_5', name: 'Particulate Matter', sub: 'PM2.5' },
    { key: 'pm10', name: 'Particulate Matter', sub: 'PM10' },
    { key: 'carbon_monoxide', name: 'Carbon Monoxide', sub: 'CO' },
    { key: 'sulphur_dioxide', name: 'Sulphur Dioxide', sub: 'SO₂' },
    { key: 'nitrogen_dioxide', name: 'Nitrogen Dioxide', sub: 'NO₂' },
    { key: 'ozone', name: 'Ozone', sub: 'O₃' },
];

export default function PollutantCards({ pollutants, stationName, action = null }) {
    return (
        <section>
            <div className="flex flex-wrap items-end justify-between gap-4 border-b border-site-line pb-4">
                <div>
                    <h2 className="site-section-title">Major Air Pollutants</h2>
                    <p className="font-display text-lg font-semibold text-brand">{stationName}</p>
                </div>
                {action}
            </div>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {ITEMS.map(({ key, name, sub }) => {
                    const value = pollutants?.[key];
                    const cat = pollutantCategory(key, value);
                    const style = categoryStyle(cat);

                    return (
                        <div
                            key={key}
                            className="group relative flex items-center gap-4 overflow-hidden rounded-2xl bg-white py-5 pr-5 pl-6 ring-1 ring-site-line transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <span className="absolute inset-y-0 left-0 w-1.5" style={{ backgroundColor: style.bar }} />
                            <span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-site-bg text-site-muted">
                                <Icon name={key} className="h-9 w-11" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="font-display text-[15px] leading-tight font-semibold text-site-ink">{name}</p>
                                <p className="text-sm text-site-muted">({sub})</p>
                            </div>
                            <div className="text-right">
                                <p className="font-display text-2xl font-bold text-site-ink tabular-nums">{formatNumber(value, key === 'carbon_monoxide' ? 0 : 1)}</p>
                                <p className="text-xs font-medium text-site-muted">µg/m³</p>
                            </div>
                            {cat && cat !== 'good' && (
                                <span className="absolute top-2 right-2 size-2 rounded-full" style={{ backgroundColor: style.bar }} title="Above good level" />
                            )}
                        </div>
                    );
                })}
            </div>
        </section>
    );
}
