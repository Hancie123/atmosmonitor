import { POLLUTANTS } from '@/lib/aqi';
import { formatNumber } from '@/lib/format';

export default function PollutantGrid({ pollutants }) {
    return (
        <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            {POLLUTANTS.map(({ key, label, name, unit }) => (
                <div key={key} className="rounded-lg border border-slate-200 bg-white p-4">
                    <dt className="text-xs font-medium text-slate-500" title={name}>
                        {label}
                    </dt>
                    <dd className="mt-1 flex items-baseline gap-1">
                        <span className="text-xl font-semibold tabular-nums text-slate-900">{formatNumber(pollutants?.[key])}</span>
                        <span className="text-xs text-slate-500">{unit}</span>
                    </dd>
                </div>
            ))}
        </dl>
    );
}
