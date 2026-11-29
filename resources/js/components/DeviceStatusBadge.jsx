import { DEVICE_STATUS } from '@/lib/sensors';

export default function DeviceStatusBadge({ status }) {
    const style = DEVICE_STATUS[status] ?? DEVICE_STATUS.never_seen;

    return (
        <span className={`inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset ${style.className}`}>
            <span className={`size-1.5 rounded-full ${style.dot}`} />
            {style.label}
        </span>
    );
}
