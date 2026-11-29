import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function FlashMessages() {
    const { flash } = usePage().props;
    const [visible, setVisible] = useState(true);

    useEffect(() => {
        setVisible(true);

        if (flash?.success) {
            const timer = setTimeout(() => setVisible(false), 5000);
            return () => clearTimeout(timer);
        }
    }, [flash]);

    if (!visible || (!flash?.success && !flash?.error)) {
        return null;
    }

    const isError = Boolean(flash.error);

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={`mb-6 flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm ${
                isError ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'
            }`}
        >
            <span>{flash.error ?? flash.success}</span>
            <button type="button" onClick={() => setVisible(false)} className="opacity-60 hover:opacity-100" aria-label="Dismiss">
                ✕
            </button>
        </div>
    );
}
