import { Icon } from '@/components/site/Icons';
import { categoryStyle } from '@/lib/aqi';

const LEVEL = { good: 0, moderate: 1, unhealthy_sensitive: 2, unhealthy: 3, very_unhealthy: 4, hazardous: 5 };

/** Advice per tip, indexed by category severity (0 = good … 5 = hazardous). */
const TIPS = [
    { icon: 'running', title: 'Outdoor exercise', advice: ['Enjoy it', 'Fine for most', 'Sensitive groups: reduce', 'Reduce intensity', 'Avoid', 'Avoid'] },
    { icon: 'window', title: 'Open windows', advice: ['Ventilate freely', 'Ventilate', 'Ventilate briefly', 'Keep closed', 'Keep closed', 'Seal if possible'] },
    { icon: 'mask', title: 'Wear a mask', advice: ['Not needed', 'Not needed', 'Sensitive groups', 'Recommended (N95)', 'Required outdoors', 'Required outdoors'] },
    { icon: 'purifier', title: 'Air purifier', advice: ['Not needed', 'Optional', 'Recommended', 'Turn on', 'Run continuously', 'Run continuously'] },
    { icon: 'family', title: 'Children & elderly', advice: ['No restrictions', 'No restrictions', 'Limit outdoor time', 'Stay indoors', 'Stay indoors', 'Stay indoors'] },
];

export default function HealthTips({ category, stationName }) {
    const level = LEVEL[category?.key] ?? 0;

    return (
        <section>
            <div className="border-b border-site-line pb-4">
                <h2 className="site-section-title">Health Recommendations</h2>
                <p className="font-display text-lg font-semibold text-brand">How to protect yourself in {stationName}</p>
            </div>
            <div className="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                {TIPS.map((tip) => {
                    const advice = tip.advice[level];
                    const tone = level >= 3 ? categoryStyle(category?.key).text : level === 2 ? '#c2410c' : '#047857';

                    return (
                        <div key={tip.title} className="rounded-2xl bg-white p-5 ring-1 ring-site-line">
                            <span className="flex size-12 items-center justify-center rounded-xl bg-site-bg text-site-ink">
                                <Icon name={tip.icon} className="size-7" />
                            </span>
                            <p className="mt-4 text-sm font-medium text-site-muted">{tip.title}</p>
                            <p className="mt-0.5 font-display font-bold" style={{ color: tone }}>
                                {advice}
                            </p>
                        </div>
                    );
                })}
            </div>
            {category?.advice && <p className="mt-4 rounded-2xl bg-brand-soft px-5 py-3 text-sm text-site-ink">{category.advice}</p>}
        </section>
    );
}
