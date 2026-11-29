import { useState } from 'react';

/**
 * Two-step destructive action without browser dialogs.
 */
export default function ConfirmButton({ label, prompt = 'Are you sure?', onConfirm, tone = 'danger' }) {
    const [confirming, setConfirming] = useState(false);
    const colour = tone === 'danger' ? 'text-red-700 hover:bg-red-50' : 'text-slate-700 hover:bg-slate-50';

    if (!confirming) {
        return (
            <button
                type="button"
                onClick={() => setConfirming(true)}
                className={`rounded-lg bg-white px-3.5 py-2 text-sm font-medium shadow-sm ring-1 ring-slate-300 ring-inset ${colour}`}
            >
                {label}
            </button>
        );
    }

    return (
        <span className="flex items-center gap-2 rounded-lg bg-red-50 px-3 py-1.5 text-sm ring-1 ring-red-200">
            <span className="text-red-800">{prompt}</span>
            <button
                type="button"
                onClick={() => {
                    setConfirming(false);
                    onConfirm();
                }}
                className="font-semibold text-red-700 hover:underline"
            >
                Yes
            </button>
            <button type="button" onClick={() => setConfirming(false)} className="text-slate-600 hover:underline">
                Cancel
            </button>
        </span>
    );
}
