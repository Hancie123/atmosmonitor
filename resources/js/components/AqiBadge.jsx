import { categoryStyle } from '@/lib/aqi';

export default function AqiBadge({ category, size = 'sm' }) {
    const style = categoryStyle(category?.key);
    const sizing = size === 'lg' ? 'px-3 py-1 text-sm' : 'px-2 py-0.5 text-xs';

    return (
        <span className={`inline-flex items-center rounded-full font-medium ring-1 ring-inset ${sizing} ${style.badge}`}>
            {category?.label ?? 'No data'}
        </span>
    );
}
