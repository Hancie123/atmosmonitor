import { categoryKeyFromAqi, categoryStyle } from '@/lib/aqi';
import { formatDateTime, formatHour } from '@/lib/format';

const HEIGHT = 180;
const PADDING = { top: 12, right: 8, bottom: 24, left: 32 };
const THRESHOLDS = [50, 100, 150, 200, 300];

/**
 * Hourly US AQI bar chart. Observed hours are solid; forecast hours are faded.
 *
 * @param {{ points: Array<{ measured_at: string, us_aqi: number|null, forecast?: boolean }>, timeZone: string }} props
 */
export default function TrendChart({ points, timeZone }) {
    const data = points.filter((p) => p.us_aqi !== null && p.us_aqi !== undefined);

    if (data.length === 0) {
        return <p className="py-12 text-center text-sm text-slate-500">No hourly data available yet.</p>;
    }

    const width = 960;
    const innerWidth = width - PADDING.left - PADDING.right;
    const innerHeight = HEIGHT - PADDING.top - PADDING.bottom;
    const maxAqi = Math.max(100, ...data.map((p) => p.us_aqi));
    const yMax = THRESHOLDS.find((t) => t >= maxAqi) ?? Math.ceil(maxAqi / 100) * 100;
    const slot = innerWidth / data.length;
    const barWidth = Math.max(1, slot * 0.7);
    const y = (value) => PADDING.top + innerHeight - (value / yMax) * innerHeight;
    const labelEvery = Math.ceil(data.length / 12);
    const nowIndex = data.findIndex((p) => p.forecast);

    return (
        <svg viewBox={`0 0 ${width} ${HEIGHT}`} className="h-auto w-full" role="img" aria-label="Hourly US AQI trend">
            {[0, ...THRESHOLDS.filter((t) => t <= yMax)].map((t) => (
                <g key={t}>
                    <line x1={PADDING.left} x2={width - PADDING.right} y1={y(t)} y2={y(t)} stroke="#e2e8f0" strokeDasharray={t ? '4 4' : undefined} />
                    <text x={PADDING.left - 6} y={y(t) + 3} textAnchor="end" className="fill-slate-400 text-[10px]">
                        {t}
                    </text>
                </g>
            ))}

            {data.map((point, i) => {
                const x = PADDING.left + i * slot + (slot - barWidth) / 2;
                const top = y(point.us_aqi);
                const colour = categoryStyle(categoryKeyFromAqi(point.us_aqi)).bar;

                return (
                    <g key={`${i}-${point.measured_at}`}>
                        <rect x={x} y={top} width={barWidth} height={PADDING.top + innerHeight - top} rx={1.5} fill={colour} opacity={point.forecast ? 0.35 : 0.9}>
                            <title>{`${formatDateTime(point.measured_at, timeZone)} — US AQI ${point.us_aqi}${point.forecast ? ' (forecast)' : ''}`}</title>
                        </rect>
                        {i % labelEvery === 0 && (
                            <text x={x + barWidth / 2} y={HEIGHT - 6} textAnchor="middle" className="fill-slate-400 text-[10px]">
                                {formatHour(point.measured_at, timeZone)}
                            </text>
                        )}
                    </g>
                );
            })}

            {nowIndex > 0 && (
                <g>
                    <line
                        x1={PADDING.left + nowIndex * slot}
                        x2={PADDING.left + nowIndex * slot}
                        y1={PADDING.top}
                        y2={PADDING.top + innerHeight}
                        stroke="#0f172a"
                        strokeDasharray="3 3"
                    />
                    <text x={PADDING.left + nowIndex * slot + 4} y={PADDING.top + 8} className="fill-slate-600 text-[10px] font-medium">
                        Forecast →
                    </text>
                </g>
            )}
        </svg>
    );
}
